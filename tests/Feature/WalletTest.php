<?php

namespace Tests\Feature;

use App\Enums\EscrowStatus;
use App\Exceptions\Wallet\InsufficientFundsException;
use App\Models\Currency;
use App\Models\EscrowTransaction;
use App\Models\Post;
use App\Models\User;
use App\Models\WalletAccount;
use App\Models\WalletTransaction;
use App\Services\Wallet\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Currency::create([
            'code' => 'USD',
            'name' => 'US Dollar',
            'symbol' => '$',
        ]);
    }

    public function testManualDepositApprovalCreditsBalance(): void
    {
        $user = $this->createUser();
        $service = new WalletService();

        $transaction = $service->initiateDeposit($user, 'USD', 150, WalletTransaction::METHOD_MANUAL);

        $this->assertSame(WalletTransaction::STATUS_PENDING, $transaction->status);

        $service->approveManualDeposit($transaction);

        $account = WalletAccount::forUserAndCurrency($user->getAuthIdentifier(), 'USD');
        $account->refresh();

        $this->assertEquals('150.00000000', $account->available_balance);
        $this->assertSame(WalletTransaction::STATUS_COMPLETED, $transaction->fresh()->status);
    }

    public function testInitiatingGatewayDepositRemainsProcessing(): void
    {
        $user = $this->createUser();
        $service = new WalletService();

        $transaction = $service->initiateDeposit($user, 'USD', 50, WalletTransaction::METHOD_STRIPE);

        $this->assertSame(WalletTransaction::STATUS_PROCESSING, $transaction->status);

        $service->handleGatewayCallback($transaction->reference, WalletTransaction::STATUS_COMPLETED);

        $account = WalletAccount::forUserAndCurrency($user->getAuthIdentifier(), 'USD');
        $account->refresh();

        $this->assertEquals('50.00000000', $account->available_balance);
    }

    public function testEscrowFundingLocksBalance(): void
    {
        $buyer = $this->createUser();
        $seller = $this->createUser();
        $post = $this->createPost($seller, ['price' => 75, 'currency_code' => 'USD']);

        $account = WalletAccount::forUserAndCurrency($buyer->getAuthIdentifier(), 'USD');
        $account->credit(100, ['type' => WalletTransaction::TYPE_MANUAL_ADJUSTMENT]);

        $escrow = EscrowTransaction::create([
            'post_id' => $post->id,
            'buyer_id' => $buyer->getAuthIdentifier(),
            'seller_id' => $seller->getAuthIdentifier(),
            'amount' => 75,
            'currency_code' => 'USD',
            'status' => EscrowStatus::Funded->value,
        ]);

        $account->refresh();

        $this->assertEquals('25.00000000', $account->available_balance);
        $this->assertEquals('75.00000000', $account->locked_balance);
        $this->assertDatabaseHas('wallet_transactions', [
            'wallet_account_id' => $account->id,
            'escrow_transaction_id' => $escrow->id,
            'type' => WalletTransaction::TYPE_ESCROW_HOLD,
        ]);
    }

    public function testEscrowReleaseCapturesFunds(): void
    {
        $buyer = $this->createUser();
        $seller = $this->createUser();
        $post = $this->createPost($seller, ['price' => 60, 'currency_code' => 'USD']);

        $account = WalletAccount::forUserAndCurrency($buyer->getAuthIdentifier(), 'USD');
        $account->credit(100, ['type' => WalletTransaction::TYPE_MANUAL_ADJUSTMENT]);

        $escrow = EscrowTransaction::create([
            'post_id' => $post->id,
            'buyer_id' => $buyer->getAuthIdentifier(),
            'seller_id' => $seller->getAuthIdentifier(),
            'amount' => 60,
            'currency_code' => 'USD',
            'status' => EscrowStatus::Funded->value,
        ]);

        $escrow->status = EscrowStatus::Released->value;
        $escrow->save();

        $account->refresh();

        $this->assertEquals('40.00000000', $account->available_balance);
        $this->assertEquals('0.00000000', $account->locked_balance);
        $this->assertDatabaseHas('wallet_transactions', [
            'wallet_account_id' => $account->id,
            'escrow_transaction_id' => $escrow->id,
            'type' => WalletTransaction::TYPE_ESCROW_CAPTURE,
        ]);
    }

    public function testEscrowCancellationRefundsFunds(): void
    {
        $buyer = $this->createUser();
        $seller = $this->createUser();
        $post = $this->createPost($seller, ['price' => 45, 'currency_code' => 'USD']);

        $account = WalletAccount::forUserAndCurrency($buyer->getAuthIdentifier(), 'USD');
        $account->credit(100, ['type' => WalletTransaction::TYPE_MANUAL_ADJUSTMENT]);

        $escrow = EscrowTransaction::create([
            'post_id' => $post->id,
            'buyer_id' => $buyer->getAuthIdentifier(),
            'seller_id' => $seller->getAuthIdentifier(),
            'amount' => 45,
            'currency_code' => 'USD',
            'status' => EscrowStatus::Funded->value,
        ]);

        $escrow->status = EscrowStatus::Cancelled->value;
        $escrow->save();

        $account->refresh();

        $this->assertEquals('100.00000000', $account->available_balance);
        $this->assertEquals('0.00000000', $account->locked_balance);
        $this->assertDatabaseHas('wallet_transactions', [
            'wallet_account_id' => $account->id,
            'escrow_transaction_id' => $escrow->id,
            'type' => WalletTransaction::TYPE_ESCROW_RELEASE,
        ]);
    }

    public function testFundingEscrowWithoutBalanceFails(): void
    {
        $buyer = $this->createUser();
        $seller = $this->createUser();
        $post = $this->createPost($seller, ['price' => 30, 'currency_code' => 'USD']);

        $this->expectException(InsufficientFundsException::class);

        EscrowTransaction::create([
            'post_id' => $post->id,
            'buyer_id' => $buyer->getAuthIdentifier(),
            'seller_id' => $seller->getAuthIdentifier(),
            'amount' => 30,
            'currency_code' => 'USD',
            'status' => EscrowStatus::Funded->value,
        ]);
    }

    protected function createUser(array $attributes = []): User
    {
        $defaults = [
            'name' => 'User ' . uniqid('', true),
            'email' => uniqid('user', true) . '@example.com',
            'password' => bcrypt('password'),
        ];

        return User::create(array_merge($defaults, $attributes));
    }

    protected function createPost(User $seller, array $overrides = []): Post
    {
        $defaults = [
            'country_code' => 'US',
            'user_id' => $seller->getAuthIdentifier(),
            'category_id' => null,
            'post_type_id' => null,
            'title' => 'Sample Listing',
            'description' => 'Sample description',
            'price' => 100,
            'currency_code' => 'USD',
            'contact_name' => $seller->name,
            'email' => $seller->email,
            'accept_terms' => true,
        ];

        return Post::create(array_merge($defaults, $overrides));
    }
}