@extends('layouts.app')

@section('title', 'Log Aktivitas')
@section('heading', 'Log Aktivitas')
@section('subheading', auth()->user()->isAdmin()
    ? 'Riwayat kegiatan Admin, Tim Operasional, dan Klien di semua bidang.'
    : 'Riwayat kegiatan pada proyek yang ditugaskan kepada Anda.')

@section('nav')
    @include(auth()->user()->isAdmin() ? 'partials.nav-admin' : 'partials.nav-tim')
@endsection

@section('content')
    <div class="panel">
        <form method="GET" action="{{ url()->current() }}" class="form filter-row">
            <div class="field">
                <label for="bidang">Bidang</label>
                <select id="bidang" name="bidang">
                    <option value="">Semua bidang</option>
                    @foreach (\App\Enums\LogModule::cases() as $option)
                        <option value="{{ $option->value }}" @selected($module === $option)>{{ $option->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-ghost">Tampilkan</button>
            </div>
        </form>
    </div>

    <div class="panel">
        @if ($logs->isEmpty())
            <p class="empty">
                @if ($module)
                    Belum ada aktivitas pada bidang {{ $module->label() }}.
                    <a href="{{ url()->current() }}">Lihat semua bidang</a>
                @else
                    Belum ada aktivitas. Kegiatan tercatat di sini begitu ada yang memakai sistem.
                @endif
            </p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Waktu (WIB)</th>
                        <th scope="col">Aktivitas</th>
                        <th scope="col">Pelaku</th>
                        <th scope="col">Proyek</th>
                        <th scope="col">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($logs as $log)
                        <tr>
                            <td data-label="Waktu" class="nowrap">{{ $log->created_at->timezone(config('app.display_timezone'))->format('d M Y H:i') }}</td>
                            <td data-label="Aktivitas" class="cell-title">
                                {{ $log->actionLabel() }}
                                <span class="cell-sub">{{ $log->moduleLabel() }}</span>
                            </td>
                            <td data-label="Pelaku">{{ $log->actor?->name ?? 'Sistem' }}</td>
                            <td data-label="Proyek">{{ $log->project?->name ?? '-' }}</td>
                            <td data-label="Keterangan" class="cell-detail">{{ $log->detail ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if ($logs->hasPages())
                <nav class="pager" aria-label="Halaman log">
                    @if ($logs->previousPageUrl())
                        <a class="btn btn-ghost" href="{{ $logs->previousPageUrl() }}">Lebih baru</a>
                    @endif
                    @if ($logs->nextPageUrl())
                        <a class="btn btn-ghost" href="{{ $logs->nextPageUrl() }}">Lebih lama</a>
                    @endif
                </nav>
            @endif
        @endif
    </div>
@endsection
