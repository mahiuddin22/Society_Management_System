<?php

namespace Tests\Feature;

use App\Imports\MembersImport;
use App\Models\Bill;
use App\Models\Plot;
use App\Models\PlotAndUnit;
use App\Models\PlotType;
use App\Models\Road;
use App\Models\User;
use App\Services\BillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BusinessLogicTest extends TestCase
{
    use RefreshDatabase;

    private function seedPlotTypes(): array
    {
        return [
            'empty' => PlotType::create(['name' => 'Empty Plot', 'slug' => 'empty-plot', 'fees' => 0, 'status' => 'Active']),
            'construction' => PlotType::create(['name' => 'Under Construction', 'slug' => 'under-construction', 'fees' => 5000, 'status' => 'Active']),
            'owner' => PlotType::create(['name' => 'Owner', 'slug' => 'owner', 'fees' => 250, 'status' => 'Active']),
            'apartment' => PlotType::create(['name' => 'Apartment', 'slug' => 'apartment', 'fees' => 250, 'status' => 'Active']),
        ];
    }

    public function test_empty_plot_is_not_billed_and_under_construction_is_billed_one_unit(): void
    {
        $types = $this->seedPlotTypes();
        $road = Road::create(['number' => '07-A']);

        $emptyPlot = Plot::create([
            'road_id' => $road->id,
            'plot_type_id' => $types['empty']->id,
            'holding_no' => '01',
            'status' => 'Hold',
        ]);
        $emptyUnit = PlotAndUnit::create([
            'plot_id' => $emptyPlot->id,
            'road_id' => $road->id,
            'plot_type_id' => $types['empty']->id,
            'unique_id' => 'UTR03-07A-01-EMT',
            'holding_no' => '01',
            'name' => 'Empty Owner',
            'phone' => '01700000001',
            'collection_rate' => 0,
            'total_amount' => 0,
            'status' => 'Hold',
        ]);

        $consPlot = Plot::create([
            'road_id' => $road->id,
            'plot_type_id' => $types['construction']->id,
            'holding_no' => '04',
            'status' => 'Active',
        ]);
        $consUnit = PlotAndUnit::create([
            'plot_id' => $consPlot->id,
            'road_id' => $road->id,
            'plot_type_id' => $types['construction']->id,
            'unique_id' => 'UTR03-07A-04-CONS',
            'holding_no' => '04',
            'name' => 'Assure Group',
            'phone' => '01700000002',
            'total_flat' => 10,
            'occupied_flat' => 10,
            'collection_rate' => 5000,
            'total_amount' => 5000,
            'status' => 'Active',
        ]);

        $summary = app(BillingService::class)->generateMonthlyBills('2026-12', '2026-12-15');

        $this->assertSame(1, $summary['generated']);
        $this->assertDatabaseMissing('bills', ['plot_and_unit_id' => $emptyUnit->id]);
        $this->assertDatabaseHas('bills', [
            'plot_and_unit_id' => $consUnit->id,
            'billing_units' => 1,
            'net_amount' => 5000.00,
        ]);
    }

    public function test_excel_import_separates_roads_normalizes_group_rate_and_skips_duplicates(): void
    {
        $this->seedPlotTypes();
        $import = new MembersImport('test-job-1');

        $rows = new Collection([
            collect([
                'plot_type' => 'Apartment',
                'road' => 'Road 07-A',
                'holding_no' => '05',
                'building_name' => 'Patowary Vila',
                'total_flat' => 8,
                'occupied_flat' => 8,
                'collection_type' => 'Group',
                'flat_numbers' => null,
                'contact_person_name' => 'Hedayet Ullah',
                'person_flat_no' => null,
                'person_phone' => '01925269897',
                'person_email' => null,
                'collection_rate' => 2000,
                'discount' => 0,
                'collection_amount' => 2000,
            ]),
            collect([
                'plot_type' => 'Owner Made Building',
                'road' => 'Road 07-B',
                'holding_no' => '05',
                'building_name' => 'Other Road Building',
                'total_flat' => 1,
                'occupied_flat' => 1,
                'collection_type' => 'Individual',
                'flat_numbers' => 'A1',
                'contact_person_name' => 'Kamrul',
                'person_flat_no' => 'A1',
                'person_phone' => '01714358222',
                'person_email' => null,
                'collection_rate' => 250,
                'discount' => 0,
                'collection_amount' => 250,
            ]),
            // Duplicate of first row
            collect([
                'plot_type' => 'Apartment',
                'road' => 'Road 07-A',
                'holding_no' => '05',
                'building_name' => 'Patowary Vila',
                'total_flat' => 8,
                'occupied_flat' => 8,
                'collection_type' => 'Group',
                'flat_numbers' => null,
                'contact_person_name' => 'Hedayet Ullah',
                'person_flat_no' => null,
                'person_phone' => '01925269897',
                'person_email' => null,
                'collection_rate' => 2000,
                'discount' => 0,
                'collection_amount' => 2000,
            ]),
        ]);

        $import->collection($rows);

        $this->assertSame(2, Road::count());
        $this->assertSame(2, Plot::count());
        $this->assertSame(2, PlotAndUnit::count());

        $groupUnit = PlotAndUnit::where('holding_no', '05')->where('collection_type', 'Group')->first();
        $this->assertEquals(250.00, (float) $groupUnit->collection_rate);
        $this->assertEquals(2000.00, (float) $groupUnit->total_amount);

        app(BillingService::class)->generateMonthlyBills('2026-12', '2026-12-15');
        $this->assertDatabaseHas('bills', [
            'plot_and_unit_id' => $groupUnit->id,
            'net_amount' => 2000.00,
        ]);
    }

    public function test_record_payment_prevents_overpayment_and_member_cannot_access_admin(): void
    {
        $types = $this->seedPlotTypes();
        $road = Road::create(['number' => '13']);
        $member = User::create([
            'name' => 'Member User',
            'role' => 'member',
            'phone' => '01711111111',
            'uid' => 'UTR03-13-02-A1',
            'password' => bcrypt('Secret@123'),
        ]);
        $otherMember = User::create([
            'name' => 'Other Member',
            'role' => 'member',
            'phone' => '01722222222',
            'uid' => 'UTR03-13-02-A2',
            'password' => bcrypt('Secret@123'),
        ]);

        $plot = Plot::create([
            'road_id' => $road->id,
            'plot_type_id' => $types['owner']->id,
            'holding_no' => '02',
            'status' => 'Active',
        ]);
        $unit = PlotAndUnit::create([
            'plot_id' => $plot->id,
            'user_id' => $member->id,
            'road_id' => $road->id,
            'plot_type_id' => $types['owner']->id,
            'unique_id' => 'UTR03-13-02-A1',
            'holding_no' => '02',
            'flat_no' => 'A1',
            'name' => 'Member User',
            'phone' => '01711111111',
            'occupied_flat' => 1,
            'collection_rate' => 250,
            'total_amount' => 250,
            'status' => 'Active',
        ]);

        $bill = app(BillingService::class)->createBillForProperty($unit, '2026-12', '2026-12-15');

        $this->expectException(ValidationException::class);
        app(BillingService::class)->recordPayment($bill, ['amount' => 300, 'method' => 'Cash']);
    }

    public function test_member_role_is_blocked_from_admin_and_other_members_receipts(): void
    {
        $types = $this->seedPlotTypes();
        $road = Road::create(['number' => '13']);
        $member = User::create([
            'name' => 'Member One',
            'role' => 'member',
            'phone' => '01711111111',
            'uid' => 'UTR03-13-02-A1',
            'password' => bcrypt('Secret@123'),
        ]);
        $otherMember = User::create([
            'name' => 'Member Two',
            'role' => 'member',
            'phone' => '01722222222',
            'uid' => 'UTR03-13-02-A2',
            'password' => bcrypt('Secret@123'),
        ]);

        $plot = Plot::create([
            'road_id' => $road->id,
            'plot_type_id' => $types['owner']->id,
            'holding_no' => '02',
            'status' => 'Active',
        ]);
        $otherUnit = PlotAndUnit::create([
            'plot_id' => $plot->id,
            'user_id' => $otherMember->id,
            'road_id' => $road->id,
            'plot_type_id' => $types['owner']->id,
            'unique_id' => 'UTR03-13-02-A2',
            'holding_no' => '02',
            'flat_no' => 'A2',
            'name' => 'Member Two',
            'phone' => '01722222222',
            'occupied_flat' => 1,
            'collection_rate' => 250,
            'total_amount' => 250,
            'status' => 'Active',
        ]);

        $this->actingAs($member)->get('/admin/dashboard')->assertStatus(403);
        $this->actingAs($member)->get('/clear-cache')->assertStatus(403);
        $this->actingAs($member)->get('/member/receipt/' . $otherUnit->id)->assertStatus(403);
    }

    public function test_excel_reimport_updates_existing_unit_in_place_and_preserves_bills(): void
    {
        $this->seedPlotTypes();
        $road = Road::create(['number' => '07-A']);
        $plot = Plot::create([
            'road_id' => $road->id,
            'plot_type_id' => PlotType::where('slug', 'apartment')->first()->id,
            'holding_no' => '05',
            'status' => 'Active',
        ]);
        $existing = PlotAndUnit::create([
            'plot_id' => $plot->id,
            'road_id' => $road->id,
            'plot_type_id' => $plot->plot_type_id,
            'unique_id' => 'UTR03-07A-05-A1',
            'holding_no' => '05',
            'flat_no' => 'A1',
            'name' => 'Old Name',
            'phone' => '01911111111',
            'occupied_flat' => 1,
            'collection_rate' => 250,
            'total_amount' => 250,
            'status' => 'Active',
        ]);

        $bill = app(BillingService::class)->createBillForProperty($existing, '2026-12', '2026-12-15');

        $import = new MembersImport('test-upsert-1');
        $import->collection(new Collection([
            collect([
                'plot_type' => 'Apartment',
                'road' => 'Road 07-A',
                'holding_no' => '5', // leading-zero difference
                'building_name' => 'Updated Building',
                'total_flat' => 4,
                'occupied_flat' => 4,
                'collection_type' => 'Group',
                'flat_numbers' => 'A1', // single sample flat tag on a Group row
                'contact_person_name' => 'Updated Name',
                'person_flat_no' => null,
                'person_phone' => 'Maneger Wajed', // invalid phone should not wipe existing phone
                'person_email' => null,
                'collection_rate' => 250,
                'discount' => 0,
                'collection_amount' => 1000,
            ]),
        ]));

        $this->assertSame(1, PlotAndUnit::count());
        $existing->refresh();
        $this->assertSame('Updated Name', $existing->name);
        $this->assertSame('01911111111', $existing->phone);
        $this->assertSame(4, (int) $existing->occupied_flat);
        $this->assertSame('Group', $existing->collection_type);
        $this->assertEquals(1000.00, (float) $existing->total_amount);
        $this->assertDatabaseHas('bills', ['id' => $bill->id, 'plot_and_unit_id' => $existing->id]);
    }

    public function test_admin_can_access_all_five_reports_and_print_view(): void
    {
        $types = $this->seedPlotTypes();
        $road = Road::create(['number' => '13']);
        $admin = User::create([
            'name' => 'Admin User',
            'role' => 'admin',
            'email' => 'admin@example.com',
            'phone' => '01700000000',
            'password' => bcrypt('Secret@123'),
        ]);
        $plot = Plot::create([
            'road_id' => $road->id,
            'plot_type_id' => $types['owner']->id,
            'holding_no' => '02',
            'status' => 'Active',
        ]);
        $unit = PlotAndUnit::create([
            'plot_id' => $plot->id,
            'road_id' => $road->id,
            'plot_type_id' => $types['owner']->id,
            'unique_id' => 'UTR03-13-02-A1',
            'holding_no' => '02',
            'flat_no' => 'A1',
            'flat_numbers' => 'A1',
            'name' => 'Resident A',
            'phone' => '01711111111',
            'occupied_flat' => 1,
            'collection_rate' => 250,
            'total_amount' => 250,
            'status' => 'Active',
        ]);
        app(BillingService::class)->createBillForProperty($unit, '2026-12', '2026-12-15');

        $this->actingAs($admin)->get(route('admin.report.dues'))->assertOk()->assertSee('Due & Defaulter Report');
        $this->actingAs($admin)->get(route('admin.report.roadsummary'))->assertOk()->assertSee('Road-wise Financial Summary');
        $this->actingAs($admin)->get(route('admin.report.plotmanagement'))->assertOk()->assertSee('Plot & Units Report');
        $this->actingAs($admin)->get(route('admin.report.billcollections'))->assertOk()->assertSee('Bill Collections');
        $this->actingAs($admin)->get(route('admin.report.bulksms'))->assertOk()->assertSee('Bulk SMS Report');
        $this->actingAs($admin)->get(route('admin.report.dues', ['export' => 'print']))->assertOk()->assertSee('Uttara Sector 3 Welfare Society');
    }

    public function test_admin_sms_history_and_draft_pages_work_correctly(): void
    {
        $admin = User::create([
            'name' => 'Admin SMS',
            'role' => 'admin',
            'email' => 'adminsms@example.com',
            'phone' => '01700000001',
            'password' => bcrypt('Secret@123'),
        ]);

        \App\Models\Bulksms::create([
            'phone_no' => '8801711111111',
            'sms_type' => 'custom',
            'language' => 'english',
            'custom_sms' => 'Reminder message',
            'sending_method' => 'scheduled_message',
            'schedule_time' => now()->addHour(),
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.bulksms.smshistory', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('Pending')
            ->assertSee('16 chars');

        $this->actingAs($admin)
            ->post(route('admin.draft.store'), [
                'type' => 'Notice',
                'language' => 'Bangla',
                'message' => 'বকেয়া বিল',
            ])
            ->assertRedirect(route('admin.draft.index'));

        $this->assertDatabaseHas('drafts', [
            'type' => 'Notice',
            'length' => 9,
        ]);

        $this->actingAs($admin)->get(route('admin.bulksms.index'))->assertOk()->assertSee('Live Phone Preview');
        $this->actingAs($admin)->get(route('admin.draft.index'))->assertOk()->assertSee('SMS Templates');
        $this->actingAs($admin)->get(route('admin.draft.create'))->assertOk()->assertSee('Create SMS Template');
    }

    public function test_admin_can_view_and_update_site_settings(): void
    {
        $admin = User::create([
            'name' => 'Admin Settings',
            'role' => 'admin',
            'email' => 'adminsettings@example.com',
            'phone' => '01700000002',
            'password' => bcrypt('Secret@123'),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Society Information');

        $this->actingAs($admin)
            ->put(route('admin.settings.basic.update'), [
                'name' => 'Uttara Sector 3 Welfare Society',
                'email' => 'office@uttara3.org',
                'contact' => '01711111111',
                'address' => 'Sector 3, Uttara, Dhaka',
            ])
            ->assertRedirect(route('admin.settings.edit', ['tab' => 'basic']));

        $this->assertDatabaseHas('settings', [
            'name' => 'Uttara Sector 3 Welfare Society',
            'email' => 'office@uttara3.org',
        ]);
    }

    public function test_admin_can_view_and_update_profile(): void
    {
        $admin = User::create([
            'name' => 'Admin Profile',
            'role' => 'admin',
            'email' => 'adminprofile@example.com',
            'phone' => '01700000003',
            'password' => bcrypt('Secret@123'),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.profile'))
            ->assertOk()
            ->assertSee('Account Information');

        $this->actingAs($admin)
            ->put(route('admin.profile.update'), [
                'name' => 'Updated Admin Name',
                'email' => 'adminprofile@example.com',
                'phone' => '01799999999',
            ])
            ->assertRedirect(route('admin.profile', ['tab' => 'edit']));

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'name' => 'Updated Admin Name',
            'phone' => '01799999999',
        ]);
    }
}
