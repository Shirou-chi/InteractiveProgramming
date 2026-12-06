<?php

// Module: Shared | Owner: whole team | <x-dropdown> renders the picked value in the button, the hidden input and aria-current

namespace Tests\Feature;

use Tests\TestCase;

class DropdownTest extends TestCase
{
    public function test_value_label_pairs_mark_the_selected_option(): void
    {
        $html = (string) $this->blade(
            '<x-dropdown label="Role" name="role" :options="[\'student\' => \'Student\', \'alumni\' => \'Alumni\']" selected="alumni" />'
        );

        $this->assertStringContainsString('<label id="role-label" for="role"', $html);
        $this->assertStringContainsString('<span class="form-dropdown-text">Alumni</span>', $html);
        $this->assertStringContainsString('<input type="hidden" name="role" value="alumni">', $html);
        $this->assertMatchesRegularExpression('/dropdown-item active" data-value="alumni"\s+aria-current="true"/', $html);
        $this->assertMatchesRegularExpression('/data-value="student"\s+aria-current="false"/', $html);
    }

    public function test_plain_list_defaults_to_the_first_option(): void
    {
        $html = (string) $this->blade('<x-dropdown label="Facility" name="facility" :options="[\'Badminton Hall\', \'Gymnasium\']" />');

        $this->assertStringContainsString('<input type="hidden" name="facility" value="Badminton Hall">', $html);
        $this->assertStringContainsString('<span class="form-dropdown-text">Badminton Hall</span>', $html);
    }
}
