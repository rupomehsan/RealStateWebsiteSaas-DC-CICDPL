<?php

namespace App\Support\Accounts;

use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Management\AccountManagement\Books\Database\Models\AccountModel as Account;
use Modules\Management\AccountManagement\Books\Database\Models\BookModel as Book;
use Modules\Management\AccountManagement\Books\Database\Models\EntryModel as Entry;
use Modules\Management\AccountManagement\Books\Database\Models\LineModel as Line;

/**
 * The books of a shop. Every taka comes in through write(), which refuses an entry whose two sides differ.
 *
 * Sales, purchases, payments … are not "added": sync() is told what the books should say about one of them and writes only
 * the difference with what they say already. So the same order twice, a status that goes back and forth or a repeated run
 * can never count anything double, and nothing is ever changed or deleted.
 *
 * A line is [account key or id, party or null, amount]; a plus is debit, a minus is credit.
 */
final class Books
{
    public const TIMEZONE = 'Asia/Dhaka';

    public static function book(): ?Book
    {
        return tenancy()->check() ? Book::whereNotNull('opened_at')->first() : null;
    }

    public static function today(): string
    {
        return now(self::TIMEZONE)->toDateString();
    }

    /** Runs once the sale (purchase …) is safely saved. Trouble in the books never stops a sale: saas:books-catch-up tries again. */
    public static function later(Closure $job): void
    {
        $tenant = tenancy()->get();
        if (!$tenant) {
            return;
        }
        DB::afterCommit(fn () => tenancy()->runAs($tenant, function () use ($job) {
            try {
                self::book() && $job();
            } catch (\Throwable $e) {
                report($e);
            }
        }));
    }

    /** Makes the books say exactly $lines about $source; returns the entry that was needed, if any */
    public static function sync(string $source, string $kind, array $lines, ?Carbon $at = null, array $more = [], bool $once = false): ?Entry
    {
        return DB::transaction(function () use ($source, $kind, $lines, $at, $more, $once) {
            Book::lockForUpdate()->first();                 // one writer per shop at a time
            $ids   = Chart::ids();
            $known = Entry::where('source', $source)->exists();
            if ($known && $once) {
                return null;
            }
            $rest = [];
            foreach ($lines as [$account, $party, $amount]) {
                $key        = ($ids[$account] ?? $account) . '|' . $party;
                $rest[$key] = ($rest[$key] ?? 0) + self::cents($amount);
            }
            if ($known) {
                $have = Line::whereIn('entry_id', Entry::where('source', $source)->select('id'))->groupBy('account_id', 'party')->selectRaw('account_id, party, SUM(debit - credit) as total')->toBase()->get();
                foreach ($have as $row) {
                    $key        = $row->account_id . '|' . $row->party;
                    $rest[$key] = ($rest[$key] ?? 0) - self::cents($row->total);
                }
            }
            $rest = array_filter($rest);
            if (!$rest) {
                return null;
            }
            $lines = [];
            foreach ($rest as $key => $cents) {
                [$account, $party] = explode('|', $key, 2);
                $lines[] = [(int) $account, $party ?: null, $cents / 100];
            }

            // the first time it gets its own day; a later correction belongs to the day it was made
            return self::write($kind, $lines, $known || !$at ? self::today() : $at->copy()->timezone(self::TIMEZONE)->toDateString(), $more + ['source' => $source]);
        });
    }

    /** The only place where an entry is made */
    public static function write(string $kind, array $lines, string $date, array $more = []): Entry
    {
        return DB::transaction(function () use ($kind, $lines, $date, $more) {
            $ids   = Chart::ids();
            $lines = array_values(array_filter(array_map(fn ($l) => [$ids[$l[0]] ?? $l[0], $l[1], self::cents($l[2])], $lines), fn ($l) => $l[2] !== 0));
            if (!$lines || array_sum(array_column($lines, 2)) !== 0) {
                throw ValidationException::withMessages(['lines' => 'The two sides of an entry must be the same.']);
            }
            Book::lockForUpdate()->first();                 // numbers follow each other without a gap
            $series = self::series($kind);
            $entry  = Entry::create($more + ['kind' => $kind, 'series' => $series, 'number' => 1 + (int) Entry::where('series', $series)->max('number'), 'date' => $date, 'user_id' => auth('api')->id(), 'amount' => self::amount($kind, $lines, $ids) / 100]);
            foreach ($lines as [$account, $party, $cents]) {
                Line::create(['entry_id' => $entry->id, 'account_id' => $account, 'party' => $party, 'debit' => max(0, $cents) / 100, 'credit' => max(0, -$cents) / 100]);
            }

            return $entry;
        });
    }

    /** The kind of voucher, as accountants number them */
    public static function series(string $kind): string
    {
        return match ($kind) {
            'expense' => 'EXP', 'transfer' => 'CV', 'pos_sale', 'web_sale' => 'SV', 'return' => 'SR', 'purchase' => 'PB',
            'supplier_payment', 'refund', 'owner_out', 'loan_back', 'furniture' => 'PV',
            'customer_payment', 'courier', 'owner_in', 'loan_in', 'other_income' => 'RV',
            default => 'JV',
        };
    }

    /** The number a person knows it by: of a sale that is what the buyer pays, without the buying price that is in the same entry */
    private static function amount(string $kind, array $lines, array $ids): int
    {
        $dues = [$ids['customer_due'], $ids['courier_due'], $ids['supplier_due']];
        $due  = in_array($kind, ['pos_sale', 'web_sale', 'return', 'purchase'], true) ? abs(array_sum(array_map(fn ($l) => in_array($l[0], $dues, true) ? $l[2] : 0, $lines))) : 0;

        return $due ?: array_sum(array_map(fn ($l) => max(0, $l[2]), $lines));
    }

    /** An entry a person wrote is taken back by its opposite */
    public static function undo(Entry $entry): Entry
    {
        return DB::transaction(function () use ($entry) {
            Book::lockForUpdate()->first();
            $entry = Entry::whereKey($entry->id)->lockForUpdate()->firstOrFail();
            if ($entry->source || $entry->undone_by || $entry->undo_of) {
                throw ValidationException::withMessages(['entry' => $entry->source ? 'This was written by the system. Change the order, purchase or return itself.' : 'This was already taken back.']);
            }
            $lines = $entry->lines()->get()->map(fn ($l) => [$l->account_id, $l->party, $l->credit - $l->debit])->all();
            $back  = self::write($entry->kind, $lines, self::today(), ['undo_of' => $entry->id, 'person' => $entry->person, 'memo' => $entry->memo]);
            $entry->update(['undone_by' => $back->id]);

            return $back;
        });
    }

    /* ───────────── reading ───────────── */

    /** Balance (debit less credit) per account id, over days that are given or not */
    public static function totals(?string $from = null, ?string $to = null): array
    {
        return Line::join('ledger_entries', 'ledger_entries.id', '=', 'ledger_lines.entry_id')
            ->when($from, fn ($q) => $q->where('ledger_entries.date', '>=', $from))->when($to, fn ($q) => $q->where('ledger_entries.date', '<=', $to))
            ->groupBy('account_id')->selectRaw('account_id, SUM(debit - credit) as total')->toBase()->pluck('total', 'account_id')->map(fn ($v) => round((float) $v, 2))->all();
    }

    public static function balance(string $key, ?string $party = null): float
    {
        $id = Account::where('key', $key)->value('id');

        return round((float) Line::where('account_id', $id)->when($party !== null, fn ($q) => $q->where('party', $party))->selectRaw('SUM(debit - credit) as total')->value('total'), 2);
    }

    /** What is still open per party on one account: party => amount, and since when */
    public static function open(string $key): \Illuminate\Support\Collection
    {
        return Line::join('ledger_entries', 'ledger_entries.id', '=', 'ledger_lines.entry_id')->where('account_id', Account::where('key', $key)->value('id'))
            ->groupBy('party')->havingRaw('ABS(SUM(debit - credit)) >= 0.01')->orderBy('since')
            ->selectRaw('party, SUM(debit - credit) as total, MIN(ledger_entries.date) as since')->toBase()->get()
            ->map(fn ($r) => (object) ['party' => (string) $r->party, 'total' => round((float) $r->total, 2), 'since' => $r->since]);
    }

    private static function cents(mixed $amount): int
    {
        return (int) round((float) $amount * 100);
    }
}
