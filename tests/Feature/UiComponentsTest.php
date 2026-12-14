<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/**
 * Batch 0 component library contract: the accessible/money-critical bits
 * must render correctly, especially the five-state status pill (processing
 * must never fall through to failed styling).
 */
class UiComponentsTest extends TestCase
{
    public function test_status_pill_maps_all_five_states_without_processing_falling_through_to_failed(): void
    {
        $expected = [
            'pending' => 'Pending',
            'processing' => 'Processing',
            'successful' => 'Successful',
            'failed' => 'Failed',
            'refunded' => 'Refunded',
        ];

        foreach ($expected as $status => $label) {
            $html = Blade::render('<x-ui.status-pill :status="$status" />', ['status' => $status]);
            $this->assertStringContainsString($label, $html, "missing label for {$status}");
        }

        $processing = Blade::render("<x-ui.status-pill status='processing' />");
        $this->assertStringContainsString('ss-pulse', $processing);
        $this->assertStringContainsString('ss-pill-warning', $processing);
        $this->assertStringNotContainsString('ss-pill-danger', $processing, 'processing must never use failed styling');

        $failed = Blade::render("<x-ui.status-pill status='failed' />");
        $this->assertStringContainsString('ss-pill-danger', $failed);
    }

    public function test_money_component_formats_naira_with_tabular_numerals(): void
    {
        $html = Blade::render('<x-ui.money :amount="$amount" />', ['amount' => 1234.5]);

        $this->assertStringContainsString('₦1,234.50', $html);
        $this->assertStringContainsString('tabular-nums', $html);
        $this->assertStringContainsString('data-money', $html);
    }

    public function test_button_component_has_min_tap_target_and_loading_state(): void
    {
        $html = Blade::render('<x-ui.button loading>Pay</x-ui.button>');

        $this->assertStringContainsString('ss-btn', $html);
        $this->assertStringContainsString('aria-busy="true"', $html);
        $this->assertStringContainsString('disabled', $html);
        $this->assertStringContainsString('ss-spinner', $html);
    }

    public function test_input_component_associates_label_and_error(): void
    {
        $html = Blade::render('<x-ui.input name="phone" label="Phone" error="Invalid number" />');

        $this->assertStringContainsString('for="field-phone"', $html);
        $this->assertStringContainsString('id="field-phone"', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('aria-describedby="field-phone-error"', $html);
        $this->assertStringContainsString('Invalid number', $html);
        $this->assertStringContainsString('text-base', $html);
    }

    public function test_modal_exposes_the_dialog_accessibility_contract(): void
    {
        $html = Blade::render('<x-ui.modal name="pin" title="Confirm PIN">Body</x-ui.modal>');

        $this->assertStringContainsString('role="dialog"', $html);
        $this->assertStringContainsString('aria-modal="true"', $html);
        $this->assertStringContainsString('aria-labelledby="pin-title"', $html);
        $this->assertStringContainsString('keydown.escape', $html);
        $this->assertStringContainsString('trapTab', $html);
    }
}
