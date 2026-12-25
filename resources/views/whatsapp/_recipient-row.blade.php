                @php
                    $phone = $recipientPhone;
                    $recipient = $recipientRecord;
                    $enabled = $phone && $recipient && $recipient->enabled && $recipient->phone === $phone;
                    $invoiceEnabled = $enabled && $recipient->invoice_enabled;
                    $testingEnabled = $enabled && $recipient->testing_enabled;
                @endphp
                <tr data-kn-wa-recipient="{{ $customer->id }}">
                    <td><strong>{{ $customer->customer_name }}</strong></td>
                    <td>{{ $phone ?? $customer->phone }} @if(!$phone)<div class="pay-hint" style="color:#be123c">Format tidak valid</div>@endif</td>
                    <td>
                        <span class="pay-badge {{ $enabled ? 'Approved' : 'Pending' }}">{{ $enabled ? 'Reminder aktif' : 'Reminder nonaktif' }}</span>
                        <div style="margin-top:6px"><span class="pay-badge {{ $invoiceEnabled ? 'Approved' : 'Pending' }}">{{ $invoiceEnabled ? 'Invoice aktif' : 'Invoice nonaktif' }}</span></div>
                        @if($testMode)
                            <div style="margin-top:6px"><span class="pay-badge {{ $testingEnabled ? 'Approved' : 'Pending' }}">{{ $testingEnabled ? 'Testing diizinkan' : 'Testing belum diizinkan' }}</span></div>
                        @endif
                    </td>
                    <td>
                        @if($enabled)
                            <div class="pay-actions">
                                <form method="POST" action="{{ route('whatsapp.queue', $customer->id) }}">
                                    @csrf
                                    <button class="pay-btn primary" type="submit">Siapkan Reminder</button>
                                </form>
                                <form method="POST" data-kn-wa-permission action="{{ route('whatsapp.recipient', $customer->id) }}">
                                    @csrf
                                    <input type="hidden" name="enabled" value="0">
                                    <button class="pay-btn secondary" type="submit">Nonaktifkan</button>
                                </form>
                            </div>
                            <div style="margin-top:10px">
                                <form method="POST" data-kn-wa-permission class="wa-authorize" action="{{ route('whatsapp.invoice-recipient', $customer->id) }}">
                                    @csrf
                                    <input type="hidden" name="enabled" value="{{ $invoiceEnabled ? '0' : '1' }}">
                                    @if(!$invoiceEnabled)
                                        <label class="wa-check">
                                            <input type="checkbox" name="consent" value="1" required>
                                            Izin notifikasi invoice pelanggan sudah dikonfirmasi.
                                        </label>
                                    @endif
                                    <button class="pay-btn secondary" type="submit">{{ $invoiceEnabled ? 'Nonaktifkan Invoice' : 'Aktifkan Invoice' }}</button>
                                </form>
                                @if($invoiceEnabled)
                                    <form method="POST" action="{{ route('whatsapp.invoice.queue', $customer->id) }}" style="margin-top:8px">
                                        @csrf
                                        <button type="submit" class="pay-btn secondary">Siapkan Invoice Terakhir</button>
                                    </form>
                                @endif
                            </div>
                            @if($testMode)
                                <form method="POST" data-kn-wa-permission class="wa-authorize" action="{{ route('whatsapp.recipient', $customer->id) }}" style="margin-top:10px">
                                    @csrf
                                    <input type="hidden" name="permission" value="testing">
                                    <input type="hidden" name="enabled" value="{{ $testingEnabled ? '0' : '1' }}">
                                    @if(!$testingEnabled)
                                        <label class="wa-check">
                                            <input type="checkbox" name="consent" value="1" required>
                                            Nomor ini sudah disetujui untuk uji pengiriman otomatis.
                                        </label>
                                    @endif
                                    <button class="pay-btn {{ $testingEnabled ? 'secondary' : 'primary' }}" type="submit">{{ $testingEnabled ? 'Cabut Izin Testing' : 'Aktifkan Izin Testing' }}</button>
                                </form>
                            @endif
                        @elseif($phone)
                            <form method="POST" data-kn-wa-permission class="wa-authorize" action="{{ route('whatsapp.recipient', $customer->id) }}">
                                @csrf
                                <input type="hidden" name="enabled" value="1">
                                <label class="wa-check">
                                    <input type="checkbox" name="consent" value="1" required>
                                    Izin pelanggan dan status tagihannya sudah dikonfirmasi.
                                </label>
                                <button class="pay-btn secondary" type="submit">Aktifkan Reminder</button>
                            </form>
                        @else
                            <span class="pay-muted">Periksa data nomor pelanggan</span>
                        @endif
                    </td>
                </tr>
