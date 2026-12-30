<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("DROP VIEW IF EXISTS `vw_orchartapproval`;");
        DB::statement("
            CREATE VIEW `vw_orchartapproval` AS 
            select 
                `dept`.`CompanyId` AS `CompanyId`,
                `dept`.`DeptId` AS `DeptId`,
                `dept`.`ReportTo` AS `rt1`,
                `dept_checker`.`Checker` AS `CheckerDept`,
                `dept_checker`.`Name` AS `DeptheadName`,
                `dept_checker`.`Email` AS `DeptheadEmail`,
                `dept_checker`.`ReportTo` AS `rt2`,
                `div_checker`.`Checker` AS `CheckerDiv`,
                `div_head`.`Name` AS `DivheadName`,
                `div_head`.`Email` AS `DivheadEmail`,
                `div_head`.`ReportTo` AS `rt3`,
                `director`.`Name` AS `DirectorName`,
                `director`.`Email` AS `DirectorEmail` 
            from (
                (
                    (
                        (
                            (
                                select 
                                    `orchart_approvals`.`CompanyId` AS `CompanyId`,
                                    `orchart_approvals`.`DeptId` AS `DeptId`,
                                    `orchart_approvals`.`ReportTo` AS `ReportTo` 
                                from `orchart_approvals` 
                                where (`orchart_approvals`.`DeptId` is not null)
                            ) `dept` 
                            left join `orchart_approvals` `dept_checker` on(
                                (
                                    (`dept`.`ReportTo` = `dept_checker`.`id`) 
                                    and (`dept_checker`.`Position` = 'DeptHead')
                                )
                            )
                        ) 
                        left join `orchart_approvals` `div_head` on(
                            (
                                (`dept_checker`.`ReportTo` = `div_head`.`id`) 
                                and (`div_head`.`Position` = 'DivHead')
                            )
                        )
                    ) 
                    left join `orchart_approvals` `div_checker` on(
                        (
                            (`div_head`.`id` = `div_checker`.`id`) 
                            and (`div_checker`.`Position` = 'DivHead')
                        )
                    )
                ) 
                left join `orchart_approvals` `director` on(
                    (
                        (`div_head`.`ReportTo` = `director`.`id`) 
                        and (`director`.`Position` = 'Director')
                    )
                )
            )
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("DROP VIEW IF EXISTS `vw_orchartapproval`;");
    }
};
