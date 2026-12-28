<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Carbon\CarbonImmutable;

Artisan::command('budgets:generate {--year=} {--month=} {--force}', function () {
    $year = $this->option('year');
    $month = $this->option('month');
    if (($year === null) !== ($month === null)
        || ($year !== null && (! ctype_digit((string) $year) || ! ctype_digit((string) $month)
            || (int) $year < 2000 || (int) $year > 2100 || (int) $month < 1 || (int) $month > 12))) {
        $this->error('Isi --year dan --month bersama dengan bulan dan tahun yang valid.');
        return 1;
    }

    $target = $year === null
        ? CarbonImmutable::now('Asia/Jakarta')->startOfMonth()
        : CarbonImmutable::create((int) $year, (int) $month, 1, 0, 0, 0, 'Asia/Jakarta');
    if ($target->gt(CarbonImmutable::now('Asia/Jakarta')->startOfMonth())) {
        $this->error('Anggaran otomatis hanya dapat dibuat untuk bulan yang sudah dimulai.');
        return 1;
    }

    $changed = app(\App\Services\BudgetAutoGenerator::class)->generate($target, (bool) $this->option('force'));
    $this->info("Anggaran {$target->format('Y-m')} selesai; {$changed} nilai otomatis dibuat atau diperbarui.");
    return 0;
})->purpose('Hitung anggaran bulanan dari rata-rata 12 bulan pengeluaran sebelumnya');

Schedule::command('budgets:generate')->monthlyOn(1, '00:05')->timezone('Asia/Jakarta')->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('bank:rebuild {--account= : ID saldo awal tertentu} {--dry-run : Hitung dampak lalu batalkan semua perubahan}', function () {
    if (! \App\Support\BankLedger::available()) {
        $this->error('Jalankan migrasi bank_tran dan bank_balance terlebih dahulu.');
        return 1;
    }

    $account = $this->option('account');
    if ($account !== null && (! ctype_digit((string) $account) || ! \Illuminate\Support\Facades\DB::table('opening_balances')->where('id', $account)->exists())) {
        $this->error('ID saldo awal tidak ditemukan.');
        return 1;
    }

    $ids = \Illuminate\Support\Facades\DB::table('opening_balances')
        ->when($account !== null, fn ($query) => $query->where('id', $account))
        ->orderBy('id')->pluck('id');
    $oldBalances = \Illuminate\Support\Facades\DB::table('opening_balances')->whereIn('id', $ids)->pluck('current_amount', 'id');
    $changes = 0;
    \Illuminate\Support\Facades\DB::beginTransaction();
    try {
        foreach ($ids as $id) {
            \App\Support\CurrentAmount::sync((int) $id);
            $newBalance = \Illuminate\Support\Facades\DB::table('opening_balances')->where('id', $id)->value('current_amount');
            if (abs((float) $newBalance - (float) $oldBalances[$id]) >= 0.005) $changes++;
        }
        if ($this->option('dry-run')) \Illuminate\Support\Facades\DB::rollBack();
        else \Illuminate\Support\Facades\DB::commit();
    } catch (\Throwable $exception) {
        \Illuminate\Support\Facades\DB::rollBack();
        throw $exception;
    }

    $this->info(($this->option('dry-run') ? 'Simulasi: ' : '').$ids->count().' akun bank diperiksa; '.$changes.' saldo akhir berubah.');
    return 0;
})->purpose('Bangun ulang bank_tran dan bank_balance dari transaksi sumber');

\Illuminate\Support\Facades\Artisan::command('iam:admin {email}', function () {
    $user = \App\Models\User::where('email', $this->argument('email'))->sole();
    $group = \Illuminate\Support\Facades\DB::table('iam_groups')->where('administrator', true)->sole();
    \Illuminate\Support\Facades\DB::transaction(function () use ($user, $group) {
        $user->forceFill(['is_active' => true])->save();
        \Illuminate\Support\Facades\DB::table('iam_members')->updateOrInsert(['group_id' => $group->id, 'user_id' => $user->id]);
    });
    $this->info('Administrator aktif.');
});
