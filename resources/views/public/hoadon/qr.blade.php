@extends('public.layout')

@section('title', 'Thanh toán chuyển khoản')

@section('content')
    @php
        $soTien = (int) $giaoDich->SoTien;
    @endphp

    <section class="section-space">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="feature-card h-auto">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                            <a
                                href="{{ route('hoadon.show', $hoaDon->MaHD) }}"
                                class="btn btn-outline-primary"
                            >
                                <i class="bi bi-arrow-left me-2"></i>
                                Quay lại hóa đơn
                            </a>

                            <span class="badge rounded-pill text-bg-primary px-3 py-2">
                                SePay Live
                            </span>
                        </div>

                        <div class="text-center mb-4">
                            <h1 class="h3 fw-bold mb-2">
                                Thanh toán chuyển khoản
                            </h1>

                            <p class="text-muted mb-0">
                                Hóa đơn #{{ $hoaDon->MaHD }}
                            </p>
                        </div>

                        <div class="alert alert-info">
                            Quét mã QR bằng ứng dụng ngân hàng.
                            Vui lòng kiểm tra chính xác số tiền và nội dung
                            trước khi xác nhận chuyển khoản.
                        </div>

                        <div class="row g-4 align-items-center">
                            <div class="col-md-6 text-center">
                                <div class="border rounded-4 p-3 d-inline-block bg-white">
                                    <img
                                        src="{{ $qrUrl }}"
                                        alt="Mã QR thanh toán SePay"
                                        width="280"
                                        height="280"
                                        class="img-fluid"
                                        style="object-fit: contain;"
                                        referrerpolicy="no-referrer"
                                    >
                                </div>

                                <p class="small text-muted mt-2 mb-0">
                                    Mã QR dành riêng cho hóa đơn này.
                                </p>
                            </div>

                            <div class="col-md-6">
                                <div class="mb-3">
                                    <span class="text-muted small">
                                        Ngân hàng
                                    </span>
                                    <div class="fw-semibold">
                                        {{ config('sepay.bank_code') }}
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <span class="text-muted small">
                                        Chủ tài khoản
                                    </span>
                                    <div class="fw-semibold">
                                        {{ config('sepay.bank_holder') }}
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <span class="text-muted small">
                                        Số tài khoản
                                    </span>

                                    <div class="input-group">
                                        <input
                                            type="text"
                                            id="bank-account"
                                            class="form-control"
                                            value="{{ config('sepay.bank_account') }}"
                                            readonly
                                        >

                                        <button
                                            type="button"
                                            class="btn btn-outline-primary"
                                            id="copy-account"
                                        >
                                            <i class="bi bi-copy"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <span class="text-muted small">
                                        Số tiền thanh toán
                                    </span>

                                    <div class="fs-3 fw-bold text-primary">
                                        {{ number_format($soTien, 0, ',', '.') }} ₫
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <span class="text-muted small">
                                        Nội dung chuyển khoản
                                    </span>

                                    <div class="input-group">
                                        <input
                                            type="text"
                                            id="transfer-content"
                                            class="form-control fw-bold"
                                            value="{{ $maNoiDung }}"
                                            readonly
                                        >

                                        <button
                                            type="button"
                                            class="btn btn-outline-primary"
                                            id="copy-content"
                                        >
                                            <i class="bi bi-copy"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div id="payment-status" class="alert alert-info mb-3" role="status" aria-live="polite">
                            <strong>Đang chờ thanh toán.</strong>
                            Hệ thống tự động kiểm tra giao dịch qua SePay.
                        </div>

                        <button
                            type="button"
                            class="btn btn-primary w-100"
                            id="check-payment"
                        >
                            <i class="bi bi-arrow-repeat me-2"></i>
                            Kiểm tra thanh toán ngay
                        </button>

                        <div class="text-center mt-3">
                            <p class="text-muted small mb-1">
                                Không đóng trang trong khi chờ xác nhận.
                            </p>

                            <p class="text-muted small mb-0">
                                Không chuyển nhiều lần cho cùng một hóa đơn.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const statusUrl = @js(route('hoadon.payment.status', $hoaDon->MaHD));

            const invoiceUrl = @js(route('hoadon.show', $hoaDon->MaHD));

            const statusBox = document.getElementById('payment-status');
            const checkButton = document.getElementById('check-payment');

            let checking = false;
            let paymentCompleted = false;

            async function copyText(elementId, buttonId) {
                const element = document.getElementById(elementId);
                const button = document.getElementById(buttonId);

                const text = element.value || element.textContent.trim();

                try {
                    await navigator.clipboard.writeText(text);

                    const oldHtml = button.innerHTML;
                    button.innerHTML = '<i class="bi bi-check2"></i>';

                    setTimeout(function () {
                        button.innerHTML = oldHtml;
                    }, 1500);
                } catch (error) {
                    element.focus();
                    element.select();

                    alert('Không thể sao chép tự động. Vui lòng sao chép thủ công.');
                }
            }

            document.getElementById('copy-account')
                .addEventListener('click', function () {
                    copyText('bank-account', 'copy-account');
                });

            document.getElementById('copy-content')
                .addEventListener('click', function () {
                    copyText('transfer-content', 'copy-content');
                });

            async function checkPayment() {
                if (checking || paymentCompleted) {
                    return;
                }

                if (document.hidden) {
                    return;
                }

                checking = true;
                checkButton.disabled = true;

                try {
                    const response = await fetch(statusUrl, {
                        method: 'GET',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        cache: 'no-store'
                    });

                    const data = await response.json();

                    if (!response.ok) {
                        throw new Error(
                            data.message || 'Không thể kiểm tra thanh toán.'
                        );
                    }

                    if (
                        data.paid === true ||
                        data.invoiceStatus === 'DA_THANH_TOAN' ||
                        data.paymentStatus === 'THANH_CONG'
                    ) {
                        paymentCompleted = true;

                        statusBox.className = 'alert alert-success mb-3';
                        statusBox.innerHTML =
                            '<strong>Thanh toán thành công!</strong> Đang chuyển về hóa đơn...';

                        window.location.href = data.redirectUrl || invoiceUrl;
                        return;
                    }

                    if (data.paymentStatus !== 'CHO_XU_LY') {
                        window.location.href = invoiceUrl;
                        return;
                    }

                    statusBox.className = 'alert alert-info mb-3';
                    statusBox.textContent = 'Đang chờ thanh toán. Chưa ghi nhận giao dịch phù hợp.';
                } catch (error) {
                    statusBox.className = 'alert alert-danger mb-3';
                    statusBox.textContent =
                        'Không kiểm tra được trạng thái. Hệ thống sẽ thử lại tự động.';
                } finally {
                    checking = false;
                    checkButton.disabled = false;
                }
            }

            // Kiểm tra trạng thái ngay khi mở trang.
            checkPayment();

            // Tiếp tục kiểm tra giao dịch mỗi 5 giây.
            setInterval(checkPayment, 5000);

            // Khi quay lại tab, kiểm tra lại ngay.
            document.addEventListener('visibilitychange', function () {
                if (!document.hidden) {
                    checkPayment();
                }
            });

            checkButton.addEventListener('click', checkPayment);
        });
    </script>
@endsection
