<div class="main-header nav nav-item hor-header">
    <div class="container">
        <div class="main-header-left ">
            <a class="animated-arrow hor-toggle horizontal-navtoggle"><span></span></a><!-- sidebar-toggle-->
            <a class="header-brand" href="#">
                {{-- <img src="{{asset('assets/img/brand/logo-white.png')}}" class="desktop-dark">
                <img src="{{asset('assets/img/brand/logo.png')}}" class="desktop-logo">
                <img src="{{asset('assets/img/brand/favicon.png')}}" class="desktop-logo-1">
                <img src="{{asset('assets/img/brand/favicon-white.png')}}" class="desktop-logo-dark"> --}}
                <h4>Admin Panel</h4>
            </a>
            <div class="main-header-center  ms-4">

            </div>
        </div><!-- search -->
        <div class="main-header-right">
            <ul class="nav nav-item  navbar-nav-right ms-auto">

                <li class="nav-link" id="bs-example-navbar-collapse-1">
                    <form class="navbar-form" role="search">
                        <div class="input-group">
                            <input type="text" class="form-control" placeholder="Search">
                            <span class="input-group-btn">
                                <button type="reset" class="btn btn-default">
                                    <i class="fas fa-times"></i>
                                </button>
                                <button type="submit" class="btn btn-default nav-link resp-btn">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="header-icon-svgs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                </button>
                            </span>
                        </div>
                    </form>
                </li>
                <li class="nav-item full-screen fullscreen-button">
                    <a class="new nav-link full-screen-link" href="#"><svg xmlns="http://www.w3.org/2000/svg" class="header-icon-svgs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"></path></svg></a>
                </li>
                @if (config('updater.enabled'))
                <li class="dropdown nav-item main-header-notification" id="system-update-menu">
                    <a class="new nav-link position-relative" href="#" data-bs-toggle="dropdown" aria-expanded="false" title="Cek Update Aplikasi">
                        <svg xmlns="http://www.w3.org/2000/svg" class="header-icon-svgs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                        <span class="pulse d-none" id="update-pulse"></span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end" style="min-width: 300px;">
                        <div class="menu-header-content bg-primary text-start p-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <h6 class="dropdown-title mb-0 tx-14 fw-semibold text-white">Update Aplikasi</h6>
                                <button type="button" class="btn btn-sm btn-light py-0 px-2" id="btn-check-update" style="font-size: 11px;">Cek Ulang</button>
                            </div>
                            <p class="mb-0 text-white-50 mt-1" style="font-size: 11px;" id="update-version-text">Memeriksa versi...</p>
                        </div>
                        <div class="p-3" id="update-body-content">
                            <p class="mb-0 text-muted" style="font-size: 12px;">Sedang memeriksa pembaruan dari GitHub...</p>
                        </div>
                    </div>
                </li>
                @endif
                <li class="dropdown main-profile-menu nav nav-item nav-link">
                    <a class="profile-user d-flex" href=""><img alt="" src="../../assets/img/faces/6.jpg"></a>
                    <div class="dropdown-menu">
                        <div class="main-header-profile bg-primary p-3">
                            <div class="d-flex wd-100p">
                                <div class="main-img-user"><img alt="" src="../../assets/img/faces/6.jpg" class=""></div>
                                <div class="ms-3 my-auto">
                                    <h6>{{auth()->user()->email}}</h6>
                                    <span>{{auth()->user()->role}}</span>
                                </div>
                            </div>
                        </div>
                        <a class="dropdown-item" href="{{route('profile')}}"><i class="bx bx-cog"></i> Edit Profile</a>
                        <a class="dropdown-item" href="{{ route('logout') }}" onclick="event.preventDefault();
                        document.getElementById('logout-form').submit();"><i class="bx bx-log-out"></i> Sign Out</a>
                        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                            @csrf
                        </form>
                    </div>
                </li>
            </ul>
        </div>
    </div>
</div>
@if (config('updater.enabled'))
@push('script')
<script>
    $(document).ready(function() {
        function renderUpdateState(res) {
            var currentShort = res.current_sha ? res.current_sha.substring(0, 7) : 'belum tercatat';
            $('#update-version-text').text('Versi lokal: ' + currentShort);

            if (res.offline) {
                $('#update-pulse').addClass('d-none');
                $('#update-body-content').html(
                    '<p class="mb-0 text-muted" style="font-size: 12px;">' + (res.error || 'Tidak dapat terhubung ke GitHub.') + '</p>'
                );
                return;
            }

            if (res.has_update) {
                var remoteShort = res.remote_sha ? res.remote_sha.substring(0, 7) : '';
                $('#update-pulse').removeClass('d-none');
                $('#update-body-content').html(
                    '<div class="alert alert-warning p-2 mb-2" style="font-size: 12px;">' +
                        '<strong>Tersedia Update Baru (' + remoteShort + ')</strong><br>' +
                        '<span class="text-dark">' + $('<div>').text(res.commit_message).html() + '</span><br>' +
                        '<small class="text-muted">' + res.commit_date + '</small>' +
                    '</div>' +
                    '<button type="button" class="btn btn-primary btn-sm w-100" id="btn-run-update">' +
                        '<i class="mdi mdi-download"></i> Update Sekarang' +
                    '</button>'
                );
            } else {
                $('#update-pulse').addClass('d-none');
                $('#update-body-content').html(
                    '<p class="mb-0 text-success fw-semibold" style="font-size: 12px;">' +
                        '<i class="mdi mdi-check-circle"></i> Aplikasi sudah menggunakan versi terbaru.' +
                    '</p>'
                );
            }
        }

        function checkSystemUpdate(force) {
            $.get('{{ route('system.update.check') }}', force ? { force: 1 } : {}, function(res) {
                renderUpdateState(res);
            }).fail(function() {
                $('#update-body-content').html('<p class="mb-0 text-muted" style="font-size: 12px;">Gagal memeriksa update.</p>');
            });
        }

        checkSystemUpdate(false);

        $(document).on('click', '#btn-check-update', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $('#update-body-content').html('<p class="mb-0 text-muted" style="font-size: 12px;">Memeriksa pembaruan...</p>');
            checkSystemUpdate(true);
        });

        $(document).on('click', '#btn-run-update', function(e) {
            e.preventDefault();
            e.stopPropagation();
            if (!confirm('Update aplikasi sekarang? Pastikan tidak ada transaksi yang sedang diinput.')) {
                return;
            }
            var $btn = $(this);
            $btn.prop('disabled', true).text('Sedang mengunduh & memasang...');

            $.ajax({
                url: '{{ route('system.update.run') }}',
                type: 'POST',
                data: { _token: '{{ csrf_token() }}' },
                success: function(res) {
                    alert(res.message || 'Aplikasi berhasil diperbarui!');
                    window.location.reload();
                },
                error: function(xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal memperbarui aplikasi.';
                    alert(msg);
                    $btn.prop('disabled', false).html('<i class="mdi mdi-download"></i> Update Sekarang');
                }
            });
        });
    });
</script>
@endpush
@endif
