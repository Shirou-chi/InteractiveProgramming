<?php

/** Author: TAR UMT FBS team (M1-M4) */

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

    public function test_placeholder_starts_empty_and_marks_nothing_as_picked(): void
    {
        $html = (string) $this->blade(
            '<x-dropdown label="Facility" name="facility_id" :options="[1 => \'Pool\', 2 => \'Gym\']" placeholder="Pick a facility" />'
        );

        $this->assertStringContainsString('<input type="hidden" name="facility_id" value="">', $html);
        $this->assertStringContainsString('<span class="form-dropdown-text text-body-secondary">Pick a facility</span>', $html);
        $this->assertStringNotContainsString('aria-current="true"', $html);
        $this->assertStringNotContainsString('aria-invalid', $html);
    }

    public function test_placeholder_keeps_a_valid_pick(): void
    {
        $html = (string) $this->blade(
            '<x-dropdown label="Facility" name="facility_id" :options="[1 => \'Pool\', 2 => \'Gym\']" selected="2" placeholder="Pick a facility" />'
        );

        $this->assertStringContainsString('<input type="hidden" name="facility_id" value="2">', $html);
        $this->assertStringContainsString('<span class="form-dropdown-text">Gym</span>', $html);
    }

    public function test_error_and_filters_are_rendered_when_given(): void
    {
        $html = (string) $this->blade(
            '<x-dropdown label="Unit" name="unit_id" :options="[5 => \'Lane 1\']" placeholder="Pick a unit" error="Pick a unit." :filters="[5 => 1]" filter-by="facility" />'
        );

        $this->assertStringContainsString('class="form-select form-dropdown-toggle text-start is-invalid"', $html);
        $this->assertStringContainsString('aria-invalid="true" aria-describedby="unit_id-error"', $html);
        $this->assertStringContainsString('<div id="unit_id-error" class="invalid-feedback">Pick a unit.</div>', $html);
        $this->assertStringContainsString('data-filter="1"', $html);
        $this->assertStringContainsString('data-filter-by="facility"', $html);
    }
}
