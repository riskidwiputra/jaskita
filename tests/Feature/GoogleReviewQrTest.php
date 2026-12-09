<?php

namespace Tests\Feature;

use Tests\TestCase;

class GoogleReviewQrTest extends TestCase
{
    public function test_printable_google_maps_review_qr_page_is_available(): void
    {
        $this->get(route('google-business.qr'))
            ->assertOk()
            ->assertSee('Bantu kami menjadi lebih baik.')
            ->assertSee('images/qr-ulasan-google.png')
            ->assertSee('alt="QR code ulasan Google JasKita"', false)
            ->assertDontSee('Arahkan kamera ponsel')
            ->assertDontSee('Buka profil Google Maps')
            ->assertDontSee('Terima kasih telah berkunjung.')
            ->assertDontSee('Ulasan jujur Anda sangat kami hargai.')
            ->assertDontSee('Kembali ke JasKita')
            ->assertDontSee('Cetak / Simpan sebagai PDF')
            ->assertSee('Unduh PDF')
            ->assertSee('href="'.asset('qr-ulasan-jaskita.pdf').'"', false);

        $this->assertFileExists(public_path('images/qr-ulasan-google.png'));
        $this->assertFileExists(public_path('qr-ulasan-jaskita.pdf'));
    }
}
