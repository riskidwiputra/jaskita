<?php

namespace Tests\Feature;

use App\Livewire\BarangManager;
use App\Models\Barang;
use App\Models\User;
use App\Support\SizeAdvisor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CariJasTest extends TestCase
{
    use RefreshDatabase;

    private function barang(array $attributes): Barang
    {
        return Barang::create(array_merge([
            'kode_barang' => 'BR'.fake()->unique()->numerify('###'),
            'jumlah_barang' => 1,
            'harga_satuan' => 350000,
            'status' => 'tersedia',
        ], $attributes));
    }

    private function recommend(array $data)
    {
        return $this->postJson(route('cari-jas.rekomendasi'), $data);
    }

    public function test_landing_hero_asks_gender_and_size_before_showing_items(): void
    {
        $this->barang(['kode_barang' => 'JP777', 'nama_barang' => 'Jas Goldy', 'type' => 'Jas Pria', 'ukuran' => 'M']);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('studio-jas')
            ->assertSee('Ayo cari jas kamu')
            ->assertSee('name="jenis" value="pria"', false)
            ->assertSee('name="jenis" value="wanita"', false)
            ->assertSee('name="lebar_dada"', false)
            ->assertSee('name="panjang_badan"', false)
            ->assertSee('TIDAK TAHU UKURAN LEBAR DADA KAMU?')
            ->assertSee('name="berat_badan"', false)
            ->assertSee('name="tinggi_badan"', false)
            ->assertSee(route('cari-jas.rekomendasi'))
            ->assertDontSee('JP777');
    }

    public function test_size_advisor_follows_the_shop_size_charts(): void
    {
        // Jas pria: dada 97–102 & panjang 70–72 = M; panjang 73 naik ke L.
        $this->assertSame('M', SizeAdvisor::fromChest('pria', 100, 71));
        $this->assertSame('L', SizeAdvisor::fromChest('pria', 100, 73));
        $this->assertSame('S', SizeAdvisor::fromChest('pria', 90, 68));
        $this->assertSame('XXXL', SizeAdvisor::fromChest('pria', 130, 70));
        // Jas wanita: dada 95–100 & panjang 62–64 = L.
        $this->assertSame('L', SizeAdvisor::fromChest('wanita', 97, 63));
        $this->assertSame('M', SizeAdvisor::fromChest('wanita', 90, 60));
        // Perkiraan dari berat dan tinggi.
        $this->assertSame('L', SizeAdvisor::fromBody('pria', 70, 172));
        $this->assertSame('M', SizeAdvisor::fromBody('wanita', 55, 158));
        // Label gudang.
        $this->assertSame('XXXL', SizeAdvisor::normalize('3xl'));
        $this->assertNull(SizeAdvisor::normalize('-'));
        $this->assertSame(['M', '30', '31'], SizeAdvisor::bottomSizes('pria', 'M'));
    }

    public function test_recommendation_for_men_returns_only_item_codes_in_their_size(): void
    {
        $this->barang(['kode_barang' => 'JP001', 'nama_barang' => 'Jas Pas M', 'type' => 'Jas Pria', 'ukuran' => 'M']);
        $this->barang(['kode_barang' => 'JP002', 'nama_barang' => 'Jas Besar XL', 'type' => 'Jas Pria', 'ukuran' => 'XL']);
        // Label L, tapi ukuran yang diisi admin (dada 100, panjang 71) = M, jadi ukuran terukur yang dipakai.
        $this->barang(['kode_barang' => 'JP003', 'nama_barang' => 'Jas Terukur', 'type' => 'Jas Pria', 'ukuran' => 'L', 'lebar_dada' => 100, 'panjang_badan' => 71]);
        $this->barang(['kode_barang' => 'CP001', 'nama_barang' => 'Celana 30', 'type' => 'Celana Pria', 'ukuran' => '30']);
        $this->barang(['kode_barang' => 'CP002', 'nama_barang' => 'Celana Huruf M', 'type' => 'Celana Pria', 'ukuran' => 'M']);
        $this->barang(['kode_barang' => 'CP003', 'nama_barang' => 'Celana 36', 'type' => 'Celana Pria', 'ukuran' => '36']);
        $this->barang(['kode_barang' => 'JW001', 'nama_barang' => 'Jas Wanita M', 'type' => 'Jas Wanita', 'ukuran' => 'M']);

        $response = $this->recommend(['jenis' => 'pria', 'mode' => 'dada', 'lebar_dada' => 99, 'panjang_badan' => 71])->assertOk();

        $response->assertJsonPath('size', 'M')
            ->assertJsonPath('gender', 'pria')
            ->assertJsonPath('estimated', false);
        $this->assertSame(['JP001', 'JP003'], array_column($response->json('catalog.jas'), 'code'));
        $this->assertSame(['CP001', 'CP002'], array_column($response->json('catalog.celana'), 'code'));
        $this->assertSame('M', $response->json('catalog.jas.0.size'));
        $this->assertStringNotContainsString('Jas Pas M', $response->getContent());
    }

    public function test_recommendation_for_women_uses_women_items_and_chart(): void
    {
        $this->barang(['kode_barang' => 'JW001', 'nama_barang' => 'Blazer Wanita L', 'type' => 'Jas Wanita', 'ukuran' => 'L']);
        $this->barang(['kode_barang' => 'RW001', 'nama_barang' => 'Rok Wanita L', 'type' => 'Rok Wanita', 'ukuran' => 'L']);
        $this->barang(['kode_barang' => 'CW001', 'nama_barang' => 'Celana Wanita L', 'type' => 'Celana Wanita', 'ukuran' => 'L']);
        $this->barang(['kode_barang' => 'JP001', 'nama_barang' => 'Jas Pria L', 'type' => 'Jas Pria', 'ukuran' => 'L']);

        $response = $this->recommend(['jenis' => 'wanita', 'mode' => 'dada', 'lebar_dada' => 97, 'panjang_badan' => 63])->assertOk();

        $response->assertJsonPath('size', 'L')->assertJsonPath('gender', 'wanita');
        $this->assertSame(['JW001'], array_column($response->json('catalog.jas'), 'code'));
        $this->assertSame(['CW001', 'RW001'], array_column($response->json('catalog.celana'), 'code'));
    }

    public function test_recommendation_falls_back_to_nearest_size_and_supports_weight_height(): void
    {
        $this->barang(['kode_barang' => 'JP050', 'nama_barang' => 'Jas XL', 'type' => 'Jas Pria', 'ukuran' => 'XL']);
        $this->barang(['kode_barang' => 'CP050', 'nama_barang' => 'Celana 3XL', 'type' => 'Celana Pria', 'ukuran' => '3XL']);

        $this->recommend(['jenis' => 'pria', 'mode' => 'badan', 'berat_badan' => 90, 'tinggi_badan' => 182])
            ->assertOk()
            ->assertJsonPath('size', 'XXL')
            ->assertJsonPath('estimated', true)
            ->assertJsonPath('catalog.jas.0.code', 'JP050')
            ->assertJsonPath('nearest.jas', true)
            ->assertJsonPath('catalog.celana.0.code', 'CP050')
            ->assertJsonPath('nearest.celana', true);
    }

    public function test_recommendation_validates_input(): void
    {
        $this->recommend(['mode' => 'dada', 'lebar_dada' => '', 'panjang_badan' => 500])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['jenis', 'lebar_dada', 'panjang_badan']);

        $this->recommend(['jenis' => 'pria', 'mode' => 'badan'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['berat_badan', 'tinggi_badan']);
    }

    public function test_admin_saves_photo_video_and_measurements(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        Livewire::test(BarangManager::class)
            ->set('nama_barang', 'Jas Goldy Vente')
            ->set('type', 'Jas Pria')
            ->set('ukuran', 'M')
            ->set('jumlah_barang', 1)
            ->set('harga_satuan', 0)
            ->set('foto', UploadedFile::fake()->image('jas.jpg', 300, 400))
            ->set('video', UploadedFile::fake()->create('jas.mp4', 500, 'video/mp4'))
            ->set('lebar_dada', '100')
            ->set('panjang_badan', '71')
            ->call('save')
            ->assertHasNoErrors();

        $barang = Barang::where('nama_barang', 'Jas Goldy Vente')->firstOrFail();
        Storage::disk('public')->assertExists($barang->foto);
        Storage::disk('public')->assertExists($barang->video);
        $this->assertSame(100.0, $barang->lebar_dada);
        $this->assertSame(71.0, $barang->panjang_badan);

        $this->recommend(['jenis' => 'pria', 'mode' => 'dada', 'lebar_dada' => 100, 'panjang_badan' => 71])
            ->assertJsonPath('catalog.jas.0.photo', asset('storage/'.$barang->foto))
            ->assertJsonPath('catalog.jas.0.video', asset('storage/'.$barang->video));
    }

    public function test_admin_fields_are_optional_and_validated(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        Livewire::test(BarangManager::class)
            ->set('nama_barang', 'Jas Polos')
            ->set('type', 'Jas Pria')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertNull(Barang::where('nama_barang', 'Jas Polos')->value('lebar_dada'));

        Livewire::test(BarangManager::class)
            ->set('nama_barang', 'Jas Salah')
            ->set('type', 'Jas Pria')
            ->set('foto', UploadedFile::fake()->create('jas.pdf', 10, 'application/pdf'))
            ->assertHasErrors(['foto' => 'image'])
            ->set('foto', null)
            ->set('video', UploadedFile::fake()->create('jas.txt', 10, 'text/plain'))
            ->assertHasErrors(['video'])
            ->set('video', null)
            ->set('lebar_dada', '500')
            ->call('save')
            ->assertHasErrors(['lebar_dada']);
    }

    public function test_recommendation_returns_photo_and_video_of_each_item_code(): void
    {
        $this->barang(['kode_barang' => 'JP001', 'nama_barang' => 'Jas Goldy', 'type' => 'Jas Pria', 'ukuran' => 'M', 'foto' => 'barang/a.jpg', 'video' => 'barang/video/a.mp4']);
        $this->barang(['kode_barang' => 'JP002', 'nama_barang' => 'Jas Goldy', 'type' => 'Jas Pria', 'ukuran' => 'M', 'foto' => 'barang/b.jpg']);

        $response = $this->recommend(['jenis' => 'pria', 'mode' => 'dada', 'lebar_dada' => 100, 'panjang_badan' => 71])->assertOk();

        $this->assertSame(['JP001', 'JP002'], array_column($response->json('catalog.jas'), 'code'));
        $this->assertSame(asset('storage/barang/a.jpg'), $response->json('catalog.jas.0.photo'));
        $this->assertSame(asset('storage/barang/video/a.mp4'), $response->json('catalog.jas.0.video'));
        $this->assertSame(asset('storage/barang/b.jpg'), $response->json('catalog.jas.1.photo'));
        $this->assertNull($response->json('catalog.jas.1.video'));
    }

    public function test_landing_has_media_gallery_for_selected_items(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-gallery', false)
            ->assertSee('Lihat foto &amp; video pilihanmu', false);
    }

    public function test_recommendation_hides_rented_empty_and_deleted_items_and_names(): void
    {
        $this->barang(['kode_barang' => 'JP101', 'nama_barang' => 'Jas Rahasia', 'type' => 'Jas Pria', 'ukuran' => 'M']);
        $this->barang(['kode_barang' => 'JP102', 'nama_barang' => 'Jas Disewa', 'type' => 'Jas Pria', 'ukuran' => 'M', 'status' => 'disewa']);
        $this->barang(['kode_barang' => 'JP103', 'nama_barang' => 'Jas Habis', 'type' => 'Jas Pria', 'ukuran' => 'M', 'jumlah_barang' => 0]);
        $this->barang(['kode_barang' => 'JP104', 'nama_barang' => 'Jas Terhapus', 'type' => 'Jas Pria', 'ukuran' => 'M'])->delete();

        $response = $this->recommend(['jenis' => 'pria', 'mode' => 'dada', 'lebar_dada' => 100, 'panjang_badan' => 71])->assertOk();

        $this->assertSame(['JP101'], array_column($response->json('catalog.jas'), 'code'));
        $this->assertStringNotContainsString('Jas Rahasia', $response->getContent());
        $this->assertStringNotContainsString('350000', $response->getContent());
    }

    public function test_old_studio_page_is_gone_and_iya_prompt_is_uppercase(): void
    {
        $this->get('/studio-jas')->assertNotFound();
        $this->get('/')->assertSee('TIDAK TAHU UKURAN LEBAR DADA KAMU?')->assertSee('>IYA<', false)
            ->assertSee('UKURAN DARI BERAT DAN TINGGI BADAN HANYA PERKIRAAN.')
            ->assertSee('SAYA TAHU LEBAR DADA');
    }
}
