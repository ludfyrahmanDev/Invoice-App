<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Laporan Rekapitulasi</title>
</head>
<style>
    .col-md-6 {
        width: 50%;
    }
    .col-md-12 {
        width: 100%;
    }
    .text-end {
        text-align: right;
    }
    .text-start {
        text-align: start;
    }
    .text-center {
        text-align: center;
    }
    .border {
        border-top: 1px solid #000;
    }

    h5,h6,h4,h3 {
        margin: 0;
    }
    table {
        width: 100%;
    }

    table, th, td {
        border: 1px solid #dddd;
        border-collapse: collapse;
        padding: 8px;
    }
    body{
        font-size: 12px;
    }
    .left {
        float: left;
    }
    .right {
        float: right;
    }
    .text-right {
        text-align: right;
    }
</style>
<body>
    @include('pages.backoffice.purchase.header')
    <div class="col-md-6">
        <h3>Laporan Rekapitulasi Pembelian</h3>
    </div>
    <div class="col-md-6 text-end right" style="margin-top:-70px">
        <h5>Tanggal Cetak: {{ date('d-M-Y') }}</h5>
    </div>
    @if ($request->start_date && $request->end_date)
        <div class="col-md-12" style="margin-top: 10px; margin-bottom: 10px;">
            <h5>Periode: {{ date('d-M-Y', strtotime($request->start_date)) }} s/d {{ date('d-M-Y', strtotime($request->end_date)) }}</h5>
        </div>
    @else
        <div style="margin-bottom: 10px;"></div>
    @endif
    <table>
        <thead>
            <tr style="background-color: #f2f2f2;">
                <th style="width: 5%;" class="text-center">No</th>
                <th class="text-start">Nama</th>
                <th class="text-center">Berat Kiriman</th>
                <th class="text-center">Berat Afkir</th>
                <th class="text-center">Susut</th>
                <th class="text-center">Barang Masuk</th>
                <th class="text-right">Nilai Transaksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($data['data'] as $item)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td class="text-start">{{ $item->name }}</td>
                    <td class="text-center">{{ number_format($item->berat_kiriman) }} Kg</td>
                    <td class="text-center">{{ number_format($item->berat_afkir) }} Kg</td>
                    <td class="text-center">{{ number_format($item->susut) }} Kg</td>
                    <td class="text-center">{{ number_format($item->barang_masuk) }} Kg</td>
                    <td class="text-right">{{ Helper::price($item->nilai_transaksi) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center">Data tidak ditemukan pada periode ini</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr style="font-weight: bold; background-color: #f9f9f9;">
                <td colspan="2" class="text-center">Total</td>
                <td class="text-center">{{ number_format($data['total_kiriman']) }} Kg</td>
                <td class="text-center">{{ number_format($data['total_afkir']) }} Kg</td>
                <td class="text-center">{{ number_format($data['total_susut']) }} Kg</td>
                <td class="text-center">{{ number_format($data['total_barang_masuk']) }} Kg</td>
                <td class="text-right">{{ Helper::price($data['total_nilai']) }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
