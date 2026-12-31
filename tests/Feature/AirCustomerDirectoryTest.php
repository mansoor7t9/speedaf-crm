<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AirCustomerDirectoryTest extends TestCase
{
    public function test_directory_is_scoped_like_the_order_form(): void
    {
        DB::statement('CREATE TABLE customers (id INTEGER PRIMARY KEY, name TEXT, mobile TEXT, company_name TEXT, customer_code TEXT, status TEXT, branch_id INTEGER, created_by INTEGER, assigned_to INTEGER, deleted_at TEXT)');
        DB::statement("INSERT INTO customers VALUES
            (1,'Own','111','A','C1','active',2,7,7,NULL),
            (2,'Other','222','B','C2','active',2,8,8,NULL),
            (3,'Other branch','333','C','C3','active',3,7,7,NULL),
            (4,'Inactive','444','D','C4','inactive',2,7,7,NULL),
            (5,'Deleted','555','E','C5','active',2,7,7,'2026-01-01')");
        $manager = (new User)->forceFill(['id'=>7,'role'=>'sales_manager','branch_id'=>2,'status'=>'active']);
        $this->withoutMiddleware()->actingAs($manager)
            ->getJson('/orders/customer-directory')->assertOk()
            ->assertExactJson([['id'=>1,'name'=>'Own','mobile'=>'111','company'=>'A','code'=>'C1']]);

        $head = (new User)->forceFill(['id'=>9,'role'=>'sales_head','branch_id'=>2,'status'=>'active']);
        $this->actingAs($head)->getJson('/orders/customer-directory')->assertOk()
            ->assertJsonCount(3)->assertJsonMissing(['name'=>'Inactive'])
            ->assertJsonMissing(['name'=>'Deleted']);
    }
}
