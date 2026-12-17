<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DocumentType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Permintaan GPCH 12–13 Des 2026: dokumen legalitas lebih dari satu file & edit nama pengguna. */
class MultiFileAndUserEditTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function user(string $email): User { return User::where('email', $email)->firstOrFail(); }
    private function pdf(string $name, string $body): UploadedFile { return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n% {$body}\n%%EOF"); }

    public function test_document_can_be_registered_with_several_files(): void
    {
        Storage::fake(config('archive.disk'));
        $dc = $this->user('corsec@gpch.test');
        $type = DocumentType::where('code', 'SOP')->first();
        $res = $this->actingAs($dc)->post('/documents', [
            'code' => '', 'title' => 'Legalitas PT — Akta, SK, NIB', 'description' => 'Uji multi file', 'entity_id' => $dc->entity_id ?? 1,
            'department_id' => $dc->department_id, 'type_id' => $type->id, 'classification' => 'department', 'owner_id' => $dc->id,
            'file' => $this->pdf('akta.pdf', 'akta'),
            'extra_files' => [$this->pdf('sk-kemenkumham.pdf', 'sk'), $this->pdf('nib.pdf', 'nib')],
        ]);
        $res->assertSessionHasNoErrors();
        $doc = Document::where('title', 'Legalitas PT — Akta, SK, NIB')->firstOrFail();
        $v = $doc->versions()->first();
        $this->assertSame('akta.pdf', $v->original_name);
        $this->assertSame(['sk-kemenkumham.pdf', 'nib.pdf'], $v->files->pluck('original_name')->all());

        $this->actingAs($dc)->get(route('documents.show', $doc))->assertOk()->assertSee('sk-kemenkumham.pdf')->assertSee('nib.pdf');
        $f = $v->files->last();
        $this->actingAs($dc)->get(route('documents.files.preview', [$doc, $v, $f]))->assertOk()->assertSee('lampiran 2');
        $dl = $this->actingAs($dc)->get(route('documents.files.download', [$doc, $v, $f]))->assertOk();
        $this->assertStringContainsString('% nib', $dl->getContent());

        // lampiran tidak bisa diakses lewat versi/dokumen lain
        $other = Document::where('id', '!=', $doc->id)->whereNotNull('current_version_id')->first();
        $this->actingAs($dc)->get(route('documents.files.download', [$doc, $other->current_version_id, $f]))->assertNotFound();
    }

    public function test_it_admin_can_edit_user_name_email_and_position(): void
    {
        $it = $this->user('it@gpch.test');
        $target = User::where('role', 'bod_gm')->firstOrFail();
        $other = User::where('id', '!=', $target->id)->where('role', '!=', 'service')->firstOrFail();
        $payload = ['name' => 'Vivera SW Simatupang', 'email' => 'vivera@gpch.test', 'position' => 'General Manager',
            'role' => $target->role, 'department_id' => $target->department_id, 'is_active' => 1];

        $this->actingAs($it)->withSession(['mfa_verified_at' => now()->timestamp])
            ->put(route('admin.users.update', $target), ['email' => $other->email] + $payload)->assertSessionHasErrors('email');
        $this->actingAs($it)->withSession(['mfa_verified_at' => now()->timestamp])
            ->put(route('admin.users.update', $target), $payload)->assertSessionHas('success');

        $target->refresh();
        $this->assertSame('Vivera SW Simatupang', $target->name);
        $this->assertSame('vivera@gpch.test', $target->email);
        $this->actingAs($it)->withSession(['mfa_verified_at' => now()->timestamp])->get('/admin/users')->assertOk()->assertSee('Vivera SW Simatupang')->assertSee('Nama lengkap');
    }
}
