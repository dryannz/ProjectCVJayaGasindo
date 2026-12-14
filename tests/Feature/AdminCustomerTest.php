<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Petugas;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCustomerTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_name_cannot_break_out_of_the_delete_confirmation(): void
    {
        $admin = Petugas::factory()->create(['role' => 'admin_sales']);
        Customer::factory()->create(['nama_pt' => "PT Ba'i'); alert(1);//"]);

        $html = $this->actingAs($admin)->get(route('admin.customer.index'))->assertOk()->getContent();
        $scripts = $this->deleteConfirmations($html);

        // Tabel dan kartu ponsel masing-masing punya tombol hapus.
        $this->assertCount(2, $scripts);

        foreach ($scripts as $script) {
            // Nama harus tetap berada di dalam satu string JavaScript utuh.
            $this->assertMatchesRegularExpression('/^return (window\.)?confirm\(\'(?:[^\'\\\\]|\\\\.)*\'\);$/', $script);
            $this->assertStringContainsString('alert(1)', $script);
        }
    }

    /**
     * Isi atribut onsubmit seperti yang dibaca browser (entitas HTML sudah diurai).
     *
     * @return list<string>
     */
    private function deleteConfirmations(string $html): array
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="utf-8">'.$html);
        $forms = (new DOMXPath($document))->query('//form[@onsubmit][.//input[@name="_method" and @value="DELETE"]]');

        return array_map(fn ($form): string => $form->getAttribute('onsubmit'), iterator_to_array($forms));
    }
}
