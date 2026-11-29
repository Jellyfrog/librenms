<?php

namespace LibreNMS\Tests\Traits;

use Illuminate\Testing\TestResponse;

trait AssertsDataTable
{
    /**
     * The config array an x-data-table on the page was rendered with (the argument of dataTable() in x-data).
     *
     * @return array<string, mixed>
     */
    protected function dataTableConfig(TestResponse $response): array
    {
        $response->assertSee('dataTable(', false)->assertDontSee('bootgrid(', false);

        // @js() renders arrays as JSON.parse('<json as a js string literal>')
        $this->assertSame(1, preg_match('/x-data="dataTable\(JSON\.parse\(\'(.*?)\'\)\)"/', $response->getContent(), $matches), 'No x-data-table config on the page');

        return json_decode(json_decode('"' . $matches[1] . '"'), true, flags: JSON_THROW_ON_ERROR);
    }
}
