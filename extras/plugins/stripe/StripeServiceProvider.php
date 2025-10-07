<?php

namespace extras\plugins\stripe;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class StripeServiceProvider extends ServiceProvider
{
        public function register(): void
        {
                // No bindings required for now.
        }

        public function boot(): void
        {
                $this->registerViewNamespace();
        }

        private function registerViewNamespace(): void
        {
                $namespace = 'payment';
                $finder = View::getFinder();
                $paths = $finder->getHints()[$namespace] ?? [];
                $paths[] = __DIR__ . '/resources/views';

                View::addNamespace($namespace, $paths);
        }
}