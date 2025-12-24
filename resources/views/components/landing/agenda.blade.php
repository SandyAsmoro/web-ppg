@props(['events' => []])

{{--
    LOGIC SCRIPT
    (Tidak ada perubahan logika, hanya penyesuaian style)
--}}
<script>
    function calendarWidget(initialEvents) {
        return {
            month: '',
            year: '',
            no_of_days: [],
            blankDays: [],
            dayNames: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],
            monthNames: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
            selectedDate: null,
            events: initialEvents || [],

            initDate() {
                let today = new Date();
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
                let year = this.year;
                let month = String(this.month + 1).padStart(2, '0');
                let day = String(date).padStart(2, '0');
                let checkDate = `${year}-${month}-${day}`;
                return this.events.some(e => e.date === checkDate);
            },

            selectDate(date) {
                this.selectedDate = (this.selectedDate === date) ? null : date;
            },

            get filteredEvents() {
                let filtered = this.events.filter(e => {
                    let eventDate = new Date(e.date + 'T00:00:00');
                    let isSameMonth = eventDate.getMonth() === this.month && eventDate.getFullYear() === this.year;
                    if (this.selectedDate) {
                        return isSameMonth && eventDate.getDate() === this.selectedDate;
                    }
                    return isSameMonth;
                });

                // PERBAIKAN SORTING (TANGGAL + WAKTU)
                return filtered.sort((a, b) => {
                    // 1. Bandingkan Tanggal Dulu
                    const dateA = new Date(a.date);
                    const dateB = new Date(b.date);

                    if (dateA.getTime() !== dateB.getTime()) {
                        return dateA - dateB;
                    }

                    // 2. Jika Tanggal Sama, Bandingkan String Waktu (Format HH:MM bisa dilogika string)
                    return a.time.localeCompare(b.time);
                });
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
                this.selectedDate = null;
                this.getNoOfDays();
            },

            getNoOfDays() {
                let daysInMonth = new Date(this.year, this.month + 1, 0).getDate();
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

{{--
    TAMPILAN VIEW
--}}
<section
    id="agenda"
    class="relative py-24 bg-zinc-50 overflow-hidden"
    x-data="window.calendarWidget([])"
    x-init="events = JSON.parse($el.getAttribute('data-events')); initDate()"
    data-events='@json($events)'
>
    <div class="absolute top-0 left-0 w-full h-full overflow-hidden pointer-events-none">
        <div class="absolute -top-[10%] -right-[5%] w-96 h-96 bg-blue-100 rounded-full blur-3xl opacity-50"></div>
        <div class="absolute top-[20%] -left-[5%] w-72 h-72 bg-orange-100 rounded-full blur-3xl opacity-50"></div>
    </div>

    <div class="container relative mx-auto px-6 z-10">

        <div class="text-center mb-16">
            <h2 class="text-4xl md:text-5xl font-bold text-zinc-900 tracking-tight mb-4">
                Agenda & <span class="text-blue-600">Pengumuman</span>
            </h2>
            <p class="text-zinc-500 text-lg max-w-2xl mx-auto leading-relaxed">
                Jangan lewatkan informasi penting dan kegiatan seru yang akan datang. Tetap terhubung bersama kami.
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 xl:gap-12">

            <div class="lg:col-span-5 xl:col-span-4 h-auto lg:h-[580px]">
                <div class="bg-white rounded-3xl shadow-xl shadow-zinc-200/50 border border-white ring-1 ring-zinc-100 p-6 md:p-8 h-full flex flex-col">

                    <div class="flex justify-between items-center mb-6 flex-shrink-0">
                        <div>
                            <span class="block text-xs font-bold text-zinc-400 uppercase tracking-widest">Periode</span>
                            <h3 class="text-xl font-bold text-zinc-900" x-text="monthNames[month] + ' ' + year"></h3>
                        </div>
                        <div class="flex gap-1 bg-zinc-50 p-1 rounded-full border border-zinc-100">
                            <button @click="changeMonth(-1)" class="w-8 h-8 flex items-center justify-center rounded-full text-zinc-500 hover:bg-white hover:text-blue-600 hover:shadow-sm transition-all active:scale-95">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                            </button>
                            <button @click="changeMonth(1)" class="w-8 h-8 flex items-center justify-center rounded-full text-zinc-500 hover:bg-white hover:text-blue-600 hover:shadow-sm transition-all active:scale-95">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-7 mb-2 flex-shrink-0">
                        <template x-for="day in dayNames">
                            <div class="text-center text-[10px] font-extrabold text-zinc-400 uppercase tracking-widest py-1" x-text="day"></div>
                        </template>
                    </div>

                    <div class="grid grid-cols-7 gap-y-2 gap-x-1 content-start min-h-[300px]">

                        <template x-for="blank in blankDays">
                            <div class="h-10 w-full"></div>
                        </template>

                        <template x-for="date in no_of_days">
                            <div class="relative h-10 w-full flex items-center justify-center">
                                <div @click="selectDate(date)"
                                    class="h-9 w-9 flex items-center justify-center rounded-full cursor-pointer transition-all duration-200 relative z-10 font-medium text-sm select-none"
                                    :class="{
                                        'bg-blue-600 text-white shadow-md shadow-blue-600/30 scale-105': isSelected(date),
                                        'text-blue-600 font-bold bg-blue-50 ring-2 ring-blue-100': isToday(date) && !isSelected(date),
                                        'text-zinc-600 hover:bg-zinc-100': !isSelected(date) && !isToday(date)
                                    }">
                                    <span x-text="date"></span>

                                    <div x-show="hasEvent(date)"
                                        class="absolute bottom-1 w-1 h-1 rounded-full transition-colors"
                                        :class="isSelected(date) ? 'bg-white' : 'bg-orange-500'">
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="mt-auto pt-6 border-t border-zinc-100 flex items-center justify-center gap-4 text-xs text-zinc-500 flex-shrink-0">
                        <div class="flex items-center gap-2"><span class="w-2 h-2 rounded-full bg-blue-500"></span> Agenda</div>
                        <div class="flex items-center gap-2"><span class="w-2 h-2 rounded-full bg-orange-500"></span> Pengumuman</div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-7 xl:col-span-8 h-auto lg:h-[580px] flex flex-col">

                <div class="flex items-end justify-between mb-6 pb-4 border-b border-zinc-200 flex-shrink-0">
                    <div>
                        <h3 class="text-2xl font-bold text-zinc-900">Jadwal Kegiatan</h3>
                        <p class="text-zinc-500 text-sm mt-1">
                            Menampilkan: <span class="font-semibold text-blue-600" x-text="selectedDate ? (selectedDate + ' ' + monthNames[month] + ' ' + year) : 'Semua di Bulan ' + monthNames[month]"></span>
                        </p>
                    </div>

                    <button @click="selectedDate = null" x-show="selectedDate"
                        x-transition.opacity
                        class="text-sm font-medium text-blue-600 hover:text-blue-800 hover:bg-blue-50 px-3 py-1.5 rounded-lg transition-colors flex items-center gap-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                        Tampilkan Semua
                    </button>
                </div>

                <div class="flex-1 min-h-0 overflow-y-auto pr-3 custom-scrollbar space-y-3">

                    <template x-for="event in filteredEvents" :key="event.id">
                        <div class="group relative bg-white rounded-2xl p-4 border border-zinc-200 hover:border-blue-500/30 hover:shadow-lg hover:shadow-blue-500/5 transition-all duration-300 flex flex-col sm:flex-row gap-4">

                            <div class="flex-shrink-0 flex sm:flex-col items-center justify-center gap-1 sm:gap-0 w-full sm:w-16 h-12 sm:h-16 bg-gradient-to-br from-zinc-50 to-zinc-100 rounded-xl border border-zinc-200 group-hover:from-blue-50 group-hover:to-blue-100 group-hover:border-blue-200 transition-colors">
                                <span class="text-[10px] font-bold uppercase text-zinc-500 group-hover:text-blue-500 tracking-wider"
                                      x-text="monthNames[new Date(event.date).getMonth()].substring(0,3)"></span>
                                <span class="text-xl sm:text-2xl font-bold text-zinc-800 group-hover:text-blue-700 leading-none"
                                      x-text="new Date(event.date).getDate()"></span>
                            </div>

                            <div class="flex-grow flex flex-col justify-center">
                                <div class="flex flex-wrap gap-2 items-center mb-1.5">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider"
                                        :class="event.type === 'pengumuman'
                                            ? 'bg-orange-100 text-orange-700 border border-orange-200'
                                            : 'bg-blue-100 text-blue-700 border border-blue-200'"
                                        x-text="event.type">
                                    </span>
                                    <span class="text-xs text-zinc-400 flex items-center gap-1 bg-zinc-50 px-2 py-0.5 rounded-md border border-zinc-100">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                        <span x-text="event.time"></span>
                                    </span>
                                </div>

                                <h4 class="text-base font-bold text-zinc-900 group-hover:text-blue-600 transition-colors mb-1" x-text="event.title"></h4>
                                <p class="text-zinc-500 text-sm leading-relaxed line-clamp-2" x-text="event.description"></p>
                            </div>
                        </div>
                    </template>

                    <div x-show="filteredEvents.length === 0"
                        class="flex flex-col items-center justify-center h-full py-12 px-4 bg-white rounded-3xl border border-dashed border-zinc-300 text-center">
                        <div class="w-14 h-14 bg-zinc-50 rounded-full flex items-center justify-center mb-3">
                            <svg class="w-6 h-6 text-zinc-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        </div>
                        <h5 class="text-zinc-900 font-semibold mb-1 text-sm">Tidak ada kegiatan</h5>
                        <p class="text-zinc-500 text-xs">Belum ada agenda pada tanggal ini.</p>
                    </div>

                </div>
            </div>

        </div>
    </div>

    <style>
        .custom-scrollbar::-webkit-scrollbar {
            width: 5px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background-color: #e4e4e7;
            border-radius: 20px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background-color: #d4d4d8;
        }
    </style>
</section>
