<?php

namespace App\Console\Commands;

use App\Models\Item;
use App\Models\Product;
use App\Models\User;
use App\Services\ReceiptService;
use App\Support\CsvReader;
use App\Support\Roles;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Impor data awal dari Google Sheets yang diekspor sebagai CSV (FR-16).
 * Semua baris diproses dalam satu transaksi: ada satu baris salah, tidak ada yang tersimpan.
 */
class ImportSheetsCommand extends Command
{
    protected $signature = 'inventori:import-sheets
        {type : items | products | lots}
        {file : Path berkas CSV}
        {--user= : Email user pencatat penerimaan (default: user Bagian Persediaan pertama)}
        {--dry-run : Periksa saja, jangan simpan}';

    protected $description = 'Impor item, produk, atau penerimaan dari CSV hasil ekspor Google Sheets';

    public function handle(ReceiptService $receipts): int
    {
        $type = (string) $this->argument('type');
        $file = (string) $this->argument('file');

        if (!in_array($type, ['items', 'products', 'lots'], true)) {
            $this->error('Jenis impor harus items, products, atau lots.');

            return self::INVALID;
        }

        if (!is_file($file) || !is_readable($file)) {
            $this->error("Berkas tidak ditemukan: {$file}");

            return self::FAILURE;
        }

        try {
            $rows = CsvReader::parse((string) file_get_contents($file));
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $user = null;
        if ($type === 'lots') {
            $user = $this->option('user')
                ? User::where('email', $this->option('user'))->first()
                : User::all()->first(fn(User $u) => Roles::of($u) === Roles::PERSEDIAAN);

            if (!$user) {
                $this->error('User pencatat tidak ditemukan. Buat user Bagian Persediaan atau gunakan --user=email.');

                return self::FAILURE;
            }
        }

        $errors = [];
        $saved = 0;

        DB::beginTransaction();

        foreach ($rows as $i => $row) {
            $line = $i + 2; // baris 1 = judul kolom
            try {
                match ($type) {
                    'items' => $this->importItem($row),
                    'products' => $this->importProduct($row),
                    'lots' => $this->importLot($row, $receipts, $user),
                };
                $saved++;
            } catch (ValidationException $e) {
                $errors[$line] = collect($e->errors())->flatten()->implode(' ');
            }
        }

        if ($errors !== [] || $this->option('dry-run')) {
            DB::rollBack();
        } else {
            DB::commit();
        }

        foreach ($errors as $line => $message) {
            $this->line("<error>Baris {$line}:</error> {$message}");
        }

        if ($errors !== []) {
            $this->error('Impor dibatalkan. ' . count($errors) . ' baris bermasalah; tidak ada data yang disimpan.');

            return self::FAILURE;
        }

        $this->info($this->option('dry-run')
            ? "Pemeriksaan selesai: {$saved} baris valid (tidak disimpan)."
            : "Impor selesai: {$saved} baris tersimpan.");

        return self::SUCCESS;
    }

    private function importItem(array $row): void
    {
        $data = Validator::make([
            'code' => strtoupper($row['kode'] ?? ''),
            'name' => $row['nama'] ?? '',
            'category' => strtoupper($row['kategori'] ?? ''),
            'unit' => $row['satuan'] ?? '',
            'min_stock' => CsvReader::number($row['batas_minimum'] ?? '') ?? (($row['batas_minimum'] ?? '') === '' ? 0 : -1),
        ], [
            'code' => ['required', 'max:30', 'regex:/^[A-Z0-9]+$/', 'unique:items,code'],
            'name' => ['required', 'max:100'],
            'category' => ['required', Rule::in(['RM', 'PKG', 'LBL'])],
            'unit' => ['required', Rule::in(['kg', 'g', 'mL', 'pcs'])],
            'min_stock' => ['numeric', 'min:0'],
        ], [], ['code' => 'kode', 'name' => 'nama', 'category' => 'kategori', 'unit' => 'satuan', 'min_stock' => 'batas minimum'])->validate();

        Item::create($data + ['is_active' => true]);
    }

    private function importProduct(array $row): void
    {
        $price = CsvReader::number($row['harga_jual'] ?? '');

        $data = Validator::make([
            'name' => $row['nama'] ?? '',
            'variant' => $row['varian'] ?? '',
            'size_ml' => $row['ukuran_ml'] ?? '',
            'package_code' => strtoupper($row['kemasan_kode'] ?? ''),
            'label_code' => strtoupper($row['label_kode'] ?? ''),
            'selling_price' => $price ?? -1,
        ], [
            'name' => ['required', 'max:100'],
            'variant' => ['required', 'max:50'],
            'size_ml' => ['required', 'integer', 'min:1', 'max:5000'],
            'package_code' => ['required', Rule::exists('items', 'code')->where('category', 'PKG')->where('is_active', true)],
            'label_code' => ['required', Rule::exists('items', 'code')->where('category', 'LBL')->where('is_active', true)],
            'selling_price' => ['numeric', 'min:0'],
        ], [
            'package_code.exists' => 'Kode kemasan tidak ditemukan sebagai item PKG aktif.',
            'label_code.exists' => 'Kode label tidak ditemukan sebagai item LBL aktif.',
        ], ['name' => 'nama', 'variant' => 'varian', 'size_ml' => 'ukuran_ml', 'selling_price' => 'harga jual'])->validate();

        if (Product::where('variant', $data['variant'])->where('size_ml', $data['size_ml'])->exists()) {
            throw ValidationException::withMessages(['variant' => "Produk varian {$data['variant']} {$data['size_ml']} mL sudah ada."]);
        }

        Product::create([
            'name' => $data['name'],
            'variant' => $data['variant'],
            'size_ml' => (int) $data['size_ml'],
            'package_item_id' => Item::where('code', $data['package_code'])->value('id'),
            'label_item_id' => Item::where('code', $data['label_code'])->value('id'),
            'selling_price' => $data['selling_price'],
            'is_active' => true,
        ]);
    }

    private function importLot(array $row, ReceiptService $receipts, User $user): void
    {
        $date = CsvReader::date($row['tanggal'] ?? '');
        $qty = CsvReader::number($row['jumlah'] ?? '');
        $total = CsvReader::number($row['harga_total'] ?? '');
        $item = Item::where('code', strtoupper($row['item_kode'] ?? ''))->first();

        $errors = [];
        if (!$item) {
            $errors['item_kode'] = 'Kode item tidak ditemukan.';
        }
        if (!$date) {
            $errors['tanggal'] = 'Tanggal tidak valid (gunakan yyyy-mm-dd atau dd/mm/yyyy).';
        } elseif ($date > now()->toDateString()) {
            $errors['tanggal'] = 'Tanggal terima tidak boleh melewati hari ini.';
        }
        if ($qty === null || $qty <= 0) {
            $errors['jumlah'] = 'Jumlah harus angka lebih dari 0.';
        }
        if ($total === null || $total < 0) {
            $errors['harga_total'] = 'Harga total harus angka 0 atau lebih.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $receipts->receive([
            'item_id' => $item->id,
            'received_date' => $date,
            'qty_received' => $qty,
            'total_price' => $total,
            'supplier' => ($row['pemasok'] ?? '') !== '' ? $row['pemasok'] : null,
        ], $user);
    }
}
