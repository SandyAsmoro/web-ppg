<section id="agenda" class="py-24 bg-white"
    x-data="calendarWidget()"
    x-init="initDate()">

    <div class="container mx-auto px-6">

        <div class="text-center mb-16">
            <h2 class="text-3xl md:text-4xl font-bold text-zinc-900 mb-4">Pengumuman & Agenda</h2>
            <p class="text-zinc-500 max-w-2xl mx-auto">
                Tetap terhubung dengan kegiatan terbaru dan informasi penting dari kami.
            </p>
        </div>

        <div class="flex flex-col lg:flex-row gap-12 items-start">

            <div class="w-full lg:w-5/12">
                <div class="bg-white rounded-2xl shadow-xl shadow-blue-900/5 border border-zinc-100 overflow-hidden p-6">

                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-lg font-bold text-zinc-900" x-text="monthNames[month] + ' ' + year"></h3>
                        <div class="flex gap-2">
                            <button @click="changeMonth(-1)" class="p-2 rounded-lg hover:bg-zinc-100 text-zinc-600 transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                            </button>
                            <button @click="changeMonth(1)" class="p-2 rounded-lg hover:bg-zinc-100 text-zinc-600 transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-7 mb-2">
                        <template x-for="day in dayNames">
                            <div class="text-center text-xs font-semibold text-zinc-400 py-2" x-text="day"></div>
                        </template>
                    </div>

                    <div class="grid grid-cols-7 gap-1">
                        <template x-for="blank in blankDays">
                            <div class="h-10"></div>
                        </template>

                        <template x-for="date in no_of_days">
                            <div
                                @click="selectDate(date)"
                                class="h-10 w-10 mx-auto flex items-center justify-center rounded-full cursor-pointer transition-all duration-200 relative group"
                                :class="{
                                    'bg-blue-600 text-white shadow-md': isSelected(date),
                                    'text-blue-600 font-bold bg-blue-50': isToday(date) && !isSelected(date),
                                    'text-zinc-700 hover:bg-zinc-100': !isSelected(date) && !isToday(date)
                                }">
                                <span x-text="date"></span>

                                <div x-show="hasEvent(date)"
                                     class="absolute bottom-1 w-1 h-1 rounded-full"
                                     :class="isSelected(date) ? 'bg-white' : 'bg-blue-500'">
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="mt-6 pt-6 border-t border-zinc-100 text-center">
                        <p class="text-xs text-zinc-400">
                            *Klik tanggal bertanda titik untuk melihat detail agenda.
                        </p>
                    </div>
                </div>
            </div>

            <div class="w-full lg:w-7/12">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-bold text-zinc-900">
                        Agenda: <span x-text="selectedDate ? (selectedDate + ' ' + monthNames[month] + ' ' + year) : 'Bulan Ini'"></span>
                    </h3>
                    <button @click="selectedDate = null" x-show="selectedDate" class="text-sm text-blue-600 hover:underline">
                        Tampilkan Semua
                    </button>
                </div>

                <div class="space-y-4">
                    <template x-for="event in filteredEvents" :key="event.id">
                        <div class="flex group bg-white border border-zinc-200 rounded-xl p-4 hover:border-blue-400 hover:shadow-lg hover:shadow-blue-900/5 transition-all duration-300">

                            <div class="flex-shrink-0 mr-4 flex flex-col items-center justify-center w-16 h-16 bg-zinc-50 rounded-lg border border-zinc-100 group-hover:bg-blue-50 group-hover:text-blue-600 transition-colors">
                                <span class="text-xs font-bold uppercase text-zinc-500 group-hover:text-blue-500" x-text="monthNames[new Date(event.date).getMonth()].substring(0,3)"></span>
                                <span class="text-2xl font-bold text-zinc-800 group-hover:text-blue-700" x-text="new Date(event.date).getDate()"></span>
                            </div>

                            <div class="flex-grow">
                                <div class="flex justify-between items-start">
                                    <span
                                        class="text-[10px] font-bold px-2 py-1 rounded-full uppercase tracking-wider mb-2"
                                        :class="event.type === 'pengumuman' ? 'bg-orange-100 text-orange-600' : 'bg-blue-100 text-blue-600'"
                                        x-text="event.type">
                                    </span>
                                    <span class="text-xs text-zinc-400 flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                        <span x-text="event.time"></span>
                                    </span>
                                </div>

                                <h4 class="text-lg font-bold text-zinc-900 mb-1" x-text="event.title"></h4>
                                <p class="text-zinc-500 text-sm line-clamp-2" x-text="event.description"></p>
                            </div>
                        </div>
                    </template>

                    <div x-show="filteredEvents.length === 0" class="text-center py-10 bg-zinc-50 rounded-xl border border-dashed border-zinc-300">
                        <p class="text-zinc-400">Tidak ada agenda pada tanggal ini.</p>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script>
        function calendarWidget() {
            return {
                month: '',
                year: '',
                no_of_days: [],
                blankDays: [],
                dayNames: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],
                monthNames: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
                selectedDate: null,

                // MOCK DATA: Nanti diganti dengan data dari backend
                // Format date: YYYY-MM-DD
                events: [
                    { id: 1, title: 'Rapat Evaluasi Tahunan', date: '2025-05-15', time: '09:00 WIB', type: 'agenda', description: 'Evaluasi kinerja seluruh departemen untuk kuartal pertama tahun ini.' },
                    { id: 2, title: 'Libur Nasional: Hari Raya', date: '2025-05-20', time: 'Seharian', type: 'pengumuman', description: 'Kantor diliburkan dalam rangka memperingati hari raya keagamaan.' },
                    { id: 3, title: 'Workshop: Tailwind CSS v4', date: '2025-05-25', time: '13:00 WIB', type: 'agenda', description: 'Pelatihan teknis untuk tim developer mengenai fitur baru Tailwind.' },
                    { id: 4, title: 'Pemeliharaan Server', date: '2025-06-05', time: '22:00 WIB', type: 'pengumuman', description: 'Akan dilakukan maintenance server, website mungkin tidak dapat diakses sementara.' },
                ],

                initDate() {
                    let today = new Date();
                    // Set default bulan/tahun ke saat ini, atau hardcode ke Mei 2025 agar sesuai mock data contoh
                    this.month = today.getMonth();
                    this.year = today.getFullYear();
                    this.getNoOfDays();
                },

                isToday(date) {
                    const today = new Date();
                    const d = new Date(this.year, this.month, date);
                    return today.toDateString() === d.toDateString();
                },

                isSelected(date) {
                    if (!this.selectedDate) return false;
                    return this.selectedDate === date;
                },

                hasEvent(date) {
                    // Cek apakah tanggal ini punya event
                    let dateStr = new Date(this.year, this.month, date + 1).toISOString().slice(0, 10); // +1 karena timezone bias sederhana
                    // Normalisasi sederhana untuk JS Date object
                    let d = new Date(this.year, this.month, date);
                    let checkDate = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');

                    return this.events.some(e => e.date === checkDate);
                },

                selectDate(date) {
                    if (this.selectedDate === date) {
                        this.selectedDate = null; // Toggle off
                    } else {
                        this.selectedDate = date;
                    }
                },

                get filteredEvents() {
                    let filtered = this.events.filter(e => {
                        let eventDate = new Date(e.date);
                        // Filter by Month & Year displayed
                        let isSameMonth = eventDate.getMonth() === this.month && eventDate.getFullYear() === this.year;

                        // Filter by Selected Date (if any)
                        if (this.selectedDate) {
                            return isSameMonth && eventDate.getDate() === this.selectedDate;
                        }
                        return isSameMonth;
                    });

                    // Sort by date
                    return filtered.sort((a, b) => new Date(a.date) - new Date(b.date));
                },

                changeMonth(val) {
                    this.month += val;
                    if (this.month > 11) {
                        this.month = 0;
                        this.year++;
                    } else if (this.month < 0) {
                        this.month = 11;
                        this.year--;
                    }
                    this.selectedDate = null; // Reset selection saat ganti bulan
                    this.getNoOfDays();
                },

                getNoOfDays() {
                    let daysInMonth = new Date(this.year, this.month + 1, 0).getDate();

                    // Cari tahu hari pertama bulan ini jatuh di hari apa (0=Minggu, 1=Senin, dst)
                    let dayOfWeek = new Date(this.year, this.month, 1).getDay();

                    let blankdaysArray = [];
                    for (var i = 1; i <= dayOfWeek; i++) {
                        blankdaysArray.push(i);
                    }

                    let daysArray = [];
                    for (var i = 1; i <= daysInMonth; i++) {
                        daysArray.push(i);
                    }

                    this.blankDays = blankdaysArray;
                    this.no_of_days = daysArray;
                }
            }
        }
    </script>
</section>
