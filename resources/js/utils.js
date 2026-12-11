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

export function getPoCutoffState(cutoffHourStr = '20:00') {
    const jakarta = getJakartaNowParts();
    const match = String(cutoffHourStr || '20:00').trim().match(/^(\d{1,2})(?::(\d{2}))?$/);
    const cutoffHour = match ? Math.max(0, Math.min(23, Number(match[1]))) : 20;
    const cutoffMinute = match && match[2] ? Math.max(0, Math.min(59, Number(match[2]))) : 0;

    const nowTotalMin = jakarta.hour * 60 + jakarta.minute;
    const cutoffTotalMin = cutoffHour * 60 + cutoffMinute;
    const isAfterCutoff = nowTotalMin >= cutoffTotalMin;
    const minDeliveryDate = addDaysToIso(jakarta.dateIso, isAfterCutoff ? 2 : 1);

    return {
        isAfterCutoff,
        cutoffHour,
        cutoffMinute,
        cutoffDisplay: `${String(cutoffHour).padStart(2, '0')}.${String(cutoffMinute).padStart(2, '0')}`,
        todayDate: jakarta.dateIso,
        minDeliveryDate,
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

export function buildBuyerStatusWhatsAppUrl(order) {
    const buyerWa = formatPhoneTo62(order.customer_phone);
    const text = `Halo Kak ${order.customer_name}, update pesanan #${order.order_code} di Kueku Dapur Ibu: status saat ini *${order.status_label}* untuk jadwal ${formatIndonesianDate(order.delivery_date)} (${order.delivery_session}).`;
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
