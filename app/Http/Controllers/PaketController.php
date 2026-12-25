<?php

namespace App\Http\Controllers;

use App\Models\Paket;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class PaketController extends Controller
{
    public function index()
    {
        $pakets = Paket::orderByDesc('id')->get();

        return view('paket.index', compact('pakets'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'package_name' => [
                'required',
                'string',
                'max:255',
                'unique:packages,package_name',
            ],

            'speed' => 'required|integer|min:1|max:2147483647',

            'price' => 'required|numeric|min:0|max:9999999999999.99',

        ], [

            'package_name.unique' => 'Nama paket sudah terdaftar.',
            'package_name.required' => 'Nama paket wajib diisi.',
            'speed.required' => 'Kecepatan wajib diisi.',
            'speed.integer' => 'Kecepatan harus berupa bilangan bulat.',
            'speed.min' => 'Kecepatan minimal 1 Mbps.',
            'price.required' => 'Harga wajib diisi.',
            'price.min' => 'Harga tidak boleh negatif.',

        ]);

        try {

            $paket = Paket::create($data);

            return redirect()
                ->route('paket')
                ->with('success', 'Paket berhasil ditambahkan!')
                ->with('highlight_paket_id', $paket->id)
                ->with('highlight_label', 'BARU DITAMBAHKAN');

        } catch (\Exception $e) {

            return back()
                ->withInput()
                ->with('error', 'Gagal menambahkan paket. Silakan coba lagi.');

        }
    }

    public function update(Request $request, $id)
    {
        $paket = Paket::findOrFail($id);

        $data = $request->validate([

            'package_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('packages', 'package_name')
                    ->ignore($paket->id),
            ],

            'speed' => 'required|integer|min:1|max:2147483647',

            'price' => 'required|numeric|min:0|max:9999999999999.99',

        ], [

            'package_name.unique' => 'Nama paket sudah digunakan.',
            'package_name.required' => 'Nama paket wajib diisi.',
            'speed.required' => 'Kecepatan wajib diisi.',
            'speed.integer' => 'Kecepatan harus berupa bilangan bulat.',
            'speed.min' => 'Kecepatan minimal 1 Mbps.',
            'price.required' => 'Harga wajib diisi.',
            'price.min' => 'Harga tidak boleh negatif.',

        ]);

        try {

            $paket->update($data);

            return redirect()
                ->route('paket')
                ->with('success', 'Data paket berhasil diperbarui!')
                ->with('highlight_paket_id', $paket->id)
                ->with('highlight_label', 'BARU DIPERBARUI');

        } catch (\Exception $e) {

            return back()
                ->withInput()
                ->with('error', 'Gagal memperbarui paket.');

        }
    }

    public function destroy($id)
    {
        try {

            return DB::transaction(function () use ($id) {

                $paket = Paket::query()
                    ->lockForUpdate()
                    ->findOrFail($id);

                $isUsed = DB::table('customers')
                    ->where('package_id', $paket->id)
                    ->exists();

                if ($isUsed) {

                    return redirect()
                        ->route('paket')
                        ->with(
                            'error',
                            'Paket masih digunakan pelanggan. Pindahkan pelanggan ke paket lain sebelum menghapus.'
                        );

                }

                $nama = $paket->package_name;

                $paket->delete();

                return redirect()
                    ->route('paket')
                    ->with(
                        'success',
                        "Paket {$nama} berhasil dihapus!"
                    );

            });

        } catch (\Exception $e) {

            return back()->with(
                'error',
                'Gagal menghapus paket.'
            );

        }
    }
}