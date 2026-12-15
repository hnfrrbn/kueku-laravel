export function formatRupiah(amount) {
    const num = Number(amount) || 0;
    return 'Rp ' + num.toLocaleString('id-ID');
}

const SHORT_MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

export function formatIndonesianDate(isoDate) {
    if (!isoDate || typeof isoDate !== 'string') {
        return '-';
    }
    const clean = isoDate.slice(0, 10);
    const parts = clean.split('-');
    if (parts.length !== 3) {
        return isoDate;
    }
    const year = Number(parts[0]);
    const monthIdx = Number(parts[1]) - 1;
    const day = Number(parts[2]);
    if (!year || monthIdx < 0 || monthIdx > 11 || !day) {
        return isoDate;
    }
    return `${day} ${SHORT_MONTHS[monthIdx]} ${year}`;
}

export function formatPhoneTo62(rawPhone) {
    const digits = String(rawPhone || '').replace(/[^\d]/g, '');
    if (!digits) {
        return '6281384665386';
    }
    if (digits.startsWith('62')) {
        return digits;
    }
    if (digits.startsWith('0')) {
        return '62' + digits.slice(1);
    }
    if (digits.startsWith('8')) {
        return '62' + digits;
    }
    return digits;
}

export function getJakartaNowParts() {
    const now = new Date();
    const formatter = new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Asia/Jakarta',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    });
    const parts = Object.fromEntries(
        formatter.formatToParts(now).map((part) => [part.type, part.value])
    );
    const hour = Number(parts.hour === '24' ? '0' : parts.hour);
    const minute = Number(parts.minute || '0');
    return {
        dateIso: `${parts.year}-${parts.month}-${parts.day}`,
        hour,
        minute,
    };
}

export function addDaysToIso(baseIso, offsetDays) {
    const [y, m, d] = baseIso.split('-').map(Number);
    const utcDate = new Date(Date.UTC(y, m - 1, d + offsetDays));
    const yy = utcDate.getUTCFullYear();
    const mm = String(utcDate.getUTCMonth() + 1).padStart(2, '0');
    const dd = String(utcDate.getUTCDate()).padStart(2, '0');
    return `${yy}-${mm}-${dd}`;
}

export function parseHourMinuteParts(hourStr, fallbackHour, fallbackMinute = 0) {
    const match = String(hourStr || '').trim().match(/^(\d{1,2})(?::(\d{2}))?(?::\d{2})?$/);
    const hour = match ? Math.max(0, Math.min(23, Number(match[1]))) : fallbackHour;
    const minute = match && match[2] ? Math.max(0, Math.min(59, Number(match[2]))) : fallbackMinute;
    return {
        hour,
        minute,
        time: `${String(hour).padStart(2, '0')}:${String(minute).padStart(2, '0')}`,
        display: `${String(hour).padStart(2, '0')}.${String(minute).padStart(2, '0')}`,
    };
}

export function getPoCutoffState(cutoffHourStr = '20:00') {
    const jakarta = getJakartaNowParts();
    const cutoffParts = parseHourMinuteParts(cutoffHourStr, 20, 0);

    const nowTotalMin = jakarta.hour * 60 + jakarta.minute;
    const cutoffTotalMin = cutoffParts.hour * 60 + cutoffParts.minute;
    const isAfterCutoff = nowTotalMin >= cutoffTotalMin;
    const minDeliveryDate = addDaysToIso(jakarta.dateIso, isAfterCutoff ? 2 : 1);

    return {
        isAfterCutoff,
        cutoffHour: cutoffParts.hour,
        cutoffMinute: cutoffParts.minute,
        cutoffDisplay: cutoffParts.display,
        todayDate: jakarta.dateIso,
        minDeliveryDate,
    };
}

export function getOrderOperationalState(settings = {}) {
    const jakarta = getJakartaNowParts();
    const openParts = parseHourMinuteParts(settings.open_hour, 7, 0);
    const closeParts = parseHourMinuteParts(settings.close_hour, 20, 0);
    const isStoreOpenFlag = settings.is_store_open !== undefined ? Boolean(settings.is_store_open) : true;

    const nowMinutes = jakarta.hour * 60 + jakarta.minute;
    const openMinutes = openParts.hour * 60 + openParts.minute;
    const closeMinutes = closeParts.hour * 60 + closeParts.minute;

    const isWithinHours = nowMinutes >= openMinutes && nowMinutes < closeMinutes;
    const isManualClosed = !isStoreOpenFlag;
    const isOutsideHours = !isWithinHours;
    const isOpen = isStoreOpenFlag && isWithinHours;

    let closeReason = null;
    let bannerTitle = null;
    let bannerMessage = null;
    let rejectionMessage = null;

    if (isManualClosed) {
        closeReason = 'manual';
        bannerTitle = 'Pemesanan Sedang Tutup Sementara (Close Order)';
        bannerMessage = 'Maaf, pemesanan sedang tutup sementara oleh Dapur Ibu (Close Order). Silakan hubungi WhatsApp kami atau pantau kembali saat PO dibuka.';
        rejectionMessage = 'Maaf, pemesanan saat ini sedang tutup (Close Order Manual) oleh Dapur Ibu. Silakan coba kembali setelah PO dibuka.';
    } else if (isOutsideHours) {
        closeReason = 'outside_hours';
        bannerTitle = 'Pemesanan Sedang Tutup (Close Order)';
        bannerMessage = `Maaf, pemesanan sedang tutup (Close Order). Order kembali dibuka pukul ${openParts.display} WIB (jam operasional ${openParts.display} – ${closeParts.display} WIB).`;
        rejectionMessage = `Maaf, pemesanan sedang tutup (Close Order). Order kembali dibuka pukul ${openParts.display} WIB (jam operasional ${openParts.display} – ${closeParts.display} WIB).`;
    }

    return {
        isOpen,
        isStoreOpen: isStoreOpenFlag,
        isManualClosed,
        isOutsideHours,
        closeReason,
        openHour: openParts.time,
        openDisplay: openParts.display,
        closeHour: closeParts.time,
        closeDisplay: closeParts.display,
        hoursLabel: `${openParts.display} – ${closeParts.display} WIB`,
        bannerTitle,
        bannerMessage,
        rejectionMessage,
    };
}

export function buildGeneralWhatsAppUrl(message, storeWhatsapp62) {
    const waTarget = formatPhoneTo62(storeWhatsapp62);
    return `https://wa.me/${waTarget}?text=${encodeURIComponent(message)}`;
}

export function buildOrderWhatsAppUrl(order, paymentLabel, storeWhatsapp62, pickupAddress = '') {
    const waTarget = formatPhoneTo62(storeWhatsapp62);
    const resolvedAddress = String(pickupAddress || '').trim() || 'Jl. Kemang Timur No. 48, Kel. Bangka, Kec. Mampang Prapatan, Jakarta Selatan 12730';
    const itemLines = (order.items || [])
        .map((item) => {
            const noteStr = item.note ? ` [Catatan: ${item.note}]` : '';
            return `• ${item.quantity}× ${item.product_name} (${item.variant_name}, ${item.topping_name})${noteStr} = ${formatRupiah(item.subtotal)}`;
        })
        .join('\n');

    const lines = [
        'Halo Ibu Kueku! Saya ingin mengirim bukti pembayaran untuk pesanan (Pre-Order):',
        '',
        `*Kode Pesanan:* ${order.order_code}`,
        `*Nama:* ${order.customer_name}`,
        `*Metode Bayar:* ${paymentLabel}`,
        `*Total Tagihan:* ${formatRupiah(order.total_amount)}`,
        `*Jadwal (Pre-Order):* ${formatIndonesianDate(order.delivery_date)} (${order.delivery_session})`,
        '*Metode:* Ambil di Rumah (Self-Pickup)',
        `*Lokasi Ambil:* ${resolvedAddress}`,
        '*Ongkir:* Gratis',
        `*Catatan Ambil:* ${order.address || 'Ambil langsung di Dapur Ibu Kueku'}`,
        '',
        '*Rincian Kue:*',
        itemLines,
    ];

    if (order.greeting_card) {
        lines.push('', `*Kartu Ucapan:* "${order.greeting_card}"`);
    }

    lines.push('', 'Berikut saya lampirkan foto bukti transfernya ya Bu. Terima kasih!');

    return `https://wa.me/${waTarget}?text=${encodeURIComponent(lines.join('\n'))}`;
}

export function buildPickupMapsUrl(settings = {}) {
    const custom = String(settings?.pickup_maps_url || '').trim();
    if (custom && /^https?:\/\//i.test(custom)) {
        return custom;
    }
    const addr = String(
        settings?.pickup_address
        || 'Jl. Kemang Timur No. 48, Kel. Bangka, Kec. Mampang Prapatan, Jakarta Selatan 12730'
    ).trim();
    return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(addr)}`;
}

export function buildBuyerStatusWhatsAppUrl(order, settings = {}) {
    const buyerWa = formatPhoneTo62(order.customer_phone);
    const schedule = `${formatIndonesianDate(order.delivery_date)} (${order.delivery_session})`;
    const resolvedAddress = String(settings?.pickup_address || '').trim()
        || 'Jl. Kemang Timur No. 48, Kel. Bangka, Kec. Mampang Prapatan, Jakarta Selatan 12730';

    if (order.status === 'siap_kirim') {
        const mapsUrl = buildPickupMapsUrl(settings);
        const lines = [
            `Halo Kak ${order.customer_name}, kabar baik dari Kueku Dapur Ibu!`,
            `Pesanan *#${order.order_code}* sudah matang dan *Siap Diambil* sesuai jadwal ${schedule}.`,
            '',
            `*Lokasi Ambil (Self-Pickup):* ${resolvedAddress}`,
            `*Google Maps:* ${mapsUrl}`,
            '',
            'Silakan diambil atau kabari kami saat menuju lokasi ya Kak. Terima kasih!',
        ];
        return `https://wa.me/${buyerWa}?text=${encodeURIComponent(lines.join('\n'))}`;
    }

    const text = `Halo Kak ${order.customer_name}, update pesanan #${order.order_code} di Kueku Dapur Ibu: status saat ini *${order.status_label}* untuk jadwal ${schedule}.`;
    return `https://wa.me/${buyerWa}?text=${encodeURIComponent(text)}`;
}

export function exportRevenueWorkbook(report) {
    const XLSX = window.XLSX;
    if (!XLSX) {
        window.alert('Library SheetJS belum siap. Mohon periksa koneksi internet dan segarkan halaman.');
        return;
    }

    const wb = XLSX.utils.book_new();

    // 1. Sheet Rekap Harian
    const dailyAoa = [
        ['Tanggal', 'Jumlah Pesanan', 'Total Kue Terjual', 'Total Penghasilan (Rp)'],
        ...(report.daily || []).map((row) => [
            row.date_label,
            row.order_count,
            row.items_sold,
            row.revenue,
        ]),
    ];
    const wsDaily = XLSX.utils.aoa_to_sheet(dailyAoa);
    wsDaily['!cols'] = [{ wch: 22 }, { wch: 16 }, { wch: 18 }, { wch: 22 }];
    XLSX.utils.book_append_sheet(wb, wsDaily, 'Rekap Harian');

    // 2. Sheet Rekap Bulanan
    const monthlyAoa = [
        ['Bulan', 'Jumlah Pesanan', 'Total Kue Terjual', 'Total Penghasilan (Rp)'],
        ...(report.monthly || []).map((row) => [
            row.month_label,
            row.order_count,
            row.items_sold,
            row.revenue,
        ]),
    ];
    const wsMonthly = XLSX.utils.aoa_to_sheet(monthlyAoa);
    wsMonthly['!cols'] = [{ wch: 20 }, { wch: 16 }, { wch: 18 }, { wch: 22 }];
    XLSX.utils.book_append_sheet(wb, wsMonthly, 'Rekap Bulanan');

    // 3. Sheet Rekap Tahunan
    const yearlyAoa = [
        ['Tahun', 'Jumlah Pesanan', 'Total Kue Terjual', 'Total Penghasilan (Rp)'],
        ...(report.yearly || []).map((row) => [
            row.year,
            row.order_count,
            row.items_sold,
            row.revenue,
        ]),
    ];
    const wsYearly = XLSX.utils.aoa_to_sheet(yearlyAoa);
    wsYearly['!cols'] = [{ wch: 14 }, { wch: 16 }, { wch: 18 }, { wch: 22 }];
    XLSX.utils.book_append_sheet(wb, wsYearly, 'Rekap Tahunan');

    // 4. Sheet Detail Pesanan
    const ordersAoa = [
        ['Kode Pesanan', 'Tanggal', 'Nama Pembeli', 'No. WhatsApp', 'Detail Kue', 'Metode Bayar', 'Status', 'Total Bayar (Rp)'],
        ...(report.all_orders || []).map((row) => [
            row.order_code,
            row.order_date_label,
            row.customer_name,
            row.customer_phone,
            row.items_summary,
            row.payment_method,
            row.status,
            row.total_amount,
        ]),
    ];
    const wsOrders = XLSX.utils.aoa_to_sheet(ordersAoa);
    wsOrders['!cols'] = [
        { wch: 16 },
        { wch: 18 },
        { wch: 22 },
        { wch: 16 },
        { wch: 48 },
        { wch: 16 },
        { wch: 22 },
        { wch: 18 },
    ];
    XLSX.utils.book_append_sheet(wb, wsOrders, 'Detail Pesanan');

    XLSX.writeFile(wb, 'Laporan_Penghasilan_Kueku.xlsx');
}
