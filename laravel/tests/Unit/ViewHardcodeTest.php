<?php

namespace Tests\Unit;

use Tests\TestCase;

class ViewHardcodeTest extends TestCase
{
    public function test_dashboard_view_has_no_hardcoded_currency_or_limits(): void
    {
        $view = file_get_contents(resource_path('views/reelsetu/dashboard.blade.php'));

        $this->assertStringNotContainsString('₹', $view, 'Currency symbol must come from config, not the view');
        $this->assertStringNotContainsString('Rs ', $view, 'Price text must come from config, not the view');
        $this->assertStringNotContainsString('daily limit is', strtolower($view), 'Limit text must not be hardcoded');
    }

    public function test_composer_toolbar_row_is_in_stylesheet_not_inline(): void
    {
        $view = file_get_contents(resource_path('views/reelsetu/dashboard.blade.php'));
        $css = file_get_contents(public_path('reelsetu-asset/assets/style.css'));

        // No inline flex hack on the toolbar
        $this->assertDoesNotMatchRegularExpression('/class="composer-toolbar"\s+style=/', $view);

        // The stylesheet forces a horizontal row
        $this->assertMatchesRegularExpression(
            '/\.composer-toolbar\s*\{[^}]*display:\s*flex[^}]*flex-direction:\s*row/',
            $css
        );
    }
}
