<?php
use App\Models\User;
use App\Support\SalesLeaderboard;

$manager = (new User)->forceFill(['id'=>7,'role'=>'sales_manager','sales_visibility'=>'all']);
$head = (new User)->forceFill(['id'=>8,'role'=>'sales_head']);
$periods = SalesLeaderboard::PERIODS;
$period = 'month';
$mode = 'leaderboard';
foreach ([$manager,$head] as $viewer) {
    auth()->setUser($viewer);
    $team = $viewer->isSalesHead();
    $query = SalesLeaderboard::query($viewer,$period);
    if (in_array(7,$query->getBindings(),true) === $team || !str_contains($query->toSql(),'deleted_at')) {
        throw new RuntimeException('Unexpected leaderboard visibility');
    }
    $rows = collect([(object)['shipment_type'=>'air','assigned_to'=>7,'name'=>'Example A','kg'=>3842,'revenue'=>11526000]]);
    if ($team) {
        $rows->push((object)['shipment_type'=>'sea','assigned_to'=>8,'name'=>'Example B','kg'=>11003,'revenue'=>4716566]);
    }
    $board = SalesLeaderboard::summarize($rows);
    $html = view('mobile.status',compact('mode','board','team','periods','period'))->render();
    if (!str_contains($html,$team?'16,242,566':'11,526,000') ||
        !str_contains($html,$team?'14,845':'No Sea orders') ||
        str_contains($html,'Example B') !== $team || !str_contains($html,'period=last')) {
        throw new RuntimeException('Unexpected leaderboard totals');
    }
}
echo "CPLE leaderboard totals, tabs and access checks passed\n";
