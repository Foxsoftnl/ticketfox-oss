<?php

namespace Tests\Unit;

use App\Support\Html;
use Tests\TestCase;

class HtmlTablesTest extends TestCase
{
    public function test_tables_only_where_allowed()
    {
        $html = '<table style="min-width:75px"><colgroup><col></colgroup><tbody><tr><th colspan="1" rowspan="1"><p>IP</p></th><th><p>Naam</p></th></tr>'
            .'<tr><td colspan="2" onclick="x()"><p>.31 NPM</p></td></tr></tbody></table>';

        $kept = Html::clean($html, tables: true);
        $this->assertStringContainsString('<table>', $kept);
        $this->assertStringContainsString('<th colspan="1" rowspan="1">', $kept);
        $this->assertStringContainsString('<td colspan="2">', $kept);
        $this->assertStringNotContainsString('onclick', $kept);
        $this->assertStringNotContainsString('style', $kept);

        $plain = Html::clean($html);
        $this->assertStringNotContainsString('<table', $plain);
        $this->assertStringContainsString('.31 NPM', $plain);
    }
}
