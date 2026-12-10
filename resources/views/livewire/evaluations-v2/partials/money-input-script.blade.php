<script>
    if (typeof window.moneyInput !== 'function') {
        window.moneyInput = function(wire, propName, options = {}) {
            return {
                display: '',
                debounceTimer: null,
                format(val) {
                    if (val === null || val === undefined || val === '' || val === 0 || val === '0') {
                        return options.allowZero ? '0' : '';
                    }
                    let num;
                    if (typeof val === 'number') {
                        num = Math.round(val);
                    } else {
                        let str = String(val).trim();
                        if (/^\d+\.\d+$/.test(str)) {
                            num = Math.round(parseFloat(str));
                        } else {
                            let clean = str.replace(/\D/g, '');
                            num = clean ? parseInt(clean, 10) : 0;
                        }
                    }
                    if (!num || num === 0) return options.allowZero ? '0' : '';
                    return new Intl.NumberFormat('id-ID').format(num);
                },
                getValue() {
                    if (typeof options.getter === 'function') {
                        return options.getter();
                    }
                    if (wire && propName) {
                        try {
                            if (typeof wire.get === 'function') {
                                let v = wire.get(propName);
                                if (v !== undefined) return v;
                            }
                            let parts = String(propName).split('.');
                            let obj = wire;
                            for (let part of parts) {
                                if (obj == null) return null;
                                obj = obj[part];
                            }
                            return obj;
                        } catch (e) {
                            return options.initial !== undefined ? options.initial : null;
                        }
                    }
                    return options.initial !== undefined ? options.initial : null;
                },
                commit(raw) {
                    let clean = String(raw || '').replace(/\D/g, '');
                    let numVal = clean ? parseInt(clean, 10) : 0;
                    if (typeof options.setter === 'function') {
                        options.setter(numVal);
                    } else if (wire && propName) {
                        if (typeof wire.set === 'function') {
                            wire.set(propName, numVal);
                        }
                    }
                },
                init() {
                    let initial = options.initial !== undefined ? options.initial : this.getValue();
                    this.display = this.format(initial);

                    const syncDisplay = () => {
                        let val = this.getValue();
                        let newFormatted = this.format(val);
                        if (this.display !== newFormatted) {
                            this.display = newFormatted;
                        }
                    };

                    if (wire && propName) {
                        if (typeof wire.$watch === 'function') {
                            wire.$watch(propName, () => syncDisplay());
                            if (propName.includes('.')) {
                                wire.$watch(propName.split('.')[0], () => syncDisplay());
                            }
                        }

                        this.$watch(() => this.getValue(), () => syncDisplay());
                        window.addEventListener('money-inputs-refresh', () => syncDisplay());
                    } else if (typeof options.getter === 'function') {
                        this.$watch(() => options.getter(), () => syncDisplay());
                        window.addEventListener('money-inputs-refresh', () => syncDisplay());
                    }
                },
                update(e) {
                    let cursor = e.target.selectionStart;
                    let oldVal = e.target.value;
                    let raw = oldVal.replace(/\D/g, '');
                    let formatted = this.format(raw);
                    this.display = formatted;

                    let diff = formatted.length - oldVal.length;
                    this.$nextTick(() => {
                        let newCursor = Math.max(0, cursor + diff);
                        e.target.setSelectionRange(newCursor, newCursor);
                    });

                    clearTimeout(this.debounceTimer);
                    let debounceMs = options.debounce ?? 250;
                    this.debounceTimer = setTimeout(() => {
                        this.commit(raw);
                    }, debounceMs);
                },
                flush() {
                    clearTimeout(this.debounceTimer);
                    let raw = this.display.replace(/\D/g, '');
                    this.commit(raw);
                }
            };
        };
    }
</script>
