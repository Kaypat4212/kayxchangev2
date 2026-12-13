<?php
namespace Tests\Feature;
use App\Models\AdminSetting;
use App\Services\VirtualCardNamePolicy;
use Illuminate\Support\Facades\{DB,Schema};
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;
class VirtualCardNamePolicyTest extends TestCase {
    protected function setUp(): void {parent::setUp();config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:']);DB::purge('sqlite');Schema::create('admin_settings',function(Blueprint $t){$t->id();$t->string('key')->unique();$t->text('value')->nullable();$t->boolean('is_encrypted')->default(false);$t->timestamps();});}
    public function test_default_is_off_and_omitting_name_is_allowed(): void {$this->assertFalse(VirtualCardNamePolicy::enabled());$this->assertNull(VirtualCardNamePolicy::validateRequestedName(null));}
    public function test_off_rejects_forged_custom_name(): void {$this->expectException(\Illuminate\Validation\ValidationException::class);VirtualCardNamePolicy::validateRequestedName('Custom Cardholder');}
    public function test_on_accepts_name_and_turning_off_blocks_a_stale_form(): void {AdminSetting::set('virtual_card_custom_names_enabled','1');$this->assertSame('Alice Customer',VirtualCardNamePolicy::validateRequestedName(' Alice Customer '));AdminSetting::set('virtual_card_custom_names_enabled','0');$this->expectException(\Illuminate\Validation\ValidationException::class);VirtualCardNamePolicy::validateRequestedName('Alice Customer');}
}
