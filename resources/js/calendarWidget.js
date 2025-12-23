// resources/js/calendarWidget.js

window.calendarWidget = function(initialEvents) {
    return {
        month: '',
        year: '',
        no_of_days: [],
        blankDays: [],
        dayNames: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],
        monthNames: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September',
            'Oktober', 'November', 'Desember'
        ],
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
            if (this.selectedDate === date) {
                this.selectedDate = null;
            } else {
                this.selectedDate = date;
            }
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
