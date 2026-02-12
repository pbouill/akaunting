
export default {
    data: function () {
        return {
            current_tab: undefined,
            new_datas: false,
            model: {
                name: "",
                rate: "",
                select: "",
                default_currency: 0,
                enabled: 1
            },
            error_field: {},
            create_tax_text: true,
            button_loading: false,
        }
    },

    methods: {
        onAddItem() {
            this.new_datas = true;
            this.current_tab = undefined;
            this.error_field = {};

            if (this.model) {
                this.model.name = '';
                this.model.rate = '';
                this.model.select = '';
                // normalize default fields so both references are consistent
                this.model.default = 0;
                this.model.default_currency = 0;
                this.model.enabled = 1;
            }
        },

        onEditItem(item, index) {
            this.new_datas = false;
            this.current_tab = index;
            this.error_field = {};

            if (this.model) {
                this.model.name = item.name ? item.name : '';
                this.model.rate = item.rate ? item.rate : '';
                this.model.enabled = 1;
                this.model.default = item.default ? item.default : 0;
                this.model.default_currency = item.default ? item.default : 0;
                this.model.select = item.code ? item.code : '';
            }
        },

        onCancelItem() {
            this.current_tab = undefined;
        },

        onDataChange() {
            this.new_datas = false;
            this.current_tab = undefined;
            this.model.name = '';
            this.model.rate = '';
            this.model.select = '';
            this.model.default = 0;
            this.model.default_currency = 0;
            this.model.enabled = 1;
        },

        onSuccessMessage(response) {
            let type = response.data.success ? 'success' : 'danger';
            let timeout = 1000;

            if (response.data.important) {
                timeout = 0;
            }

            this.$notify({
                verticalAlign: 'bottom',
                horizontalAlign: 'left',
                message: response.data.message,
                timeout: timeout,
                icon: "error_outline",
                type,
            });

            this.button_loading = false;

            this.onDataChange();
        },

        onDeleteItemMessage(event) {
            let type = event.success ? 'success' : 'danger';
            let timeout = 5000;

            if (event.important) {
                timeout = 0;
            }

            this.$notify({
                verticalAlign: 'bottom',
                horizontalAlign: 'left',
                message: event.message,
                timeout: timeout,
                icon: "error_outline",
                type,
            });

            this.onDataChange();
        },

        onSubmitEvent(form_method, form_url, plus_data, form_list, form_id) {
            // Prevent duplicate submissions
            if (this.button_loading) {
                this.$notify({
                    verticalAlign: 'bottom',
                    horizontalAlign: 'left',
                    message: 'A request is already in progress. Please wait.',
                    timeout: 2000,
                    icon: "error_outline",
                    type: 'danger',
                });

                return;
            }

            this.button_loading = true;

            const formData = new FormData(this.$refs["form"]);
            let data = {};

            // If plus_data is a non-empty object, prefer it as the base payload
            if (plus_data && typeof plus_data === 'object' && Object.keys(plus_data).length > 0) {
                // Base payload comes from plus_data
                data = Object.assign({}, plus_data);

                // Merge form fields only when they are missing or empty in plus_data
                for (let [key, val] of formData.entries()) {
                    if (data[key] === undefined || data[key] === '') {
                        data[key] = val;
                    }
                }
            } else {
                // Default behavior: build payload from form fields
                for (let [key, val] of formData.entries()) {
                    Object.assign(data, {
                        [key]: val,
                    });
                }

                if (plus_data && typeof plus_data === 'object') {
                    Object.assign(data, plus_data);
                } else if (plus_data == 'type') {
                    Object.assign(data, {
                        ['type']: 'normal',
                    });
                }
            }

            // Ensure company context is included when available (wizard sets `wizard_company` in blade)
            if (typeof window !== 'undefined' && window.wizard_company && window.wizard_company.id) {
                data.company_id = window.wizard_company.id;
            }

            // Normalize default_currency values coming from FormData (could be 'true', '1', true, etc.)
            data.default_currency = (data.default_currency === '1' || data.default_currency === 1 || data.default_currency === 'true' || data.default_currency === true) ? 1 : 0;

            // Ensure rate is forced to 1 for default currency
            if (data.default_currency == 1) {
                data.rate = 1;
            }

            // If rate is empty for any reason and default_currency is set, enforce rate=1
            if ((data.default_currency == 1) && (!data.rate || Number(data.rate) <= 0)) {
                data.rate = 1;
            }

            data.enabled = 1;

            // Client-side validation for PATCH: ensure there is at least one editable field
            if (form_method == 'PATCH') {
                const editableFields = ['name', 'code', 'rate', 'default_currency', 'enabled'];
                const hasEditable = editableFields.some(f => (data[f] !== undefined && data[f] !== null && data[f] !== ''));

                if (!hasEditable) {
                    this.button_loading = false;
                    this.$notify({
                        verticalAlign: 'bottom',
                        horizontalAlign: 'left',
                        message: 'No update fields provided.',
                        timeout: 5000,
                        icon: "error_outline",
                        type: 'error',
                    });

                    return;
                }
            }

            // Explicitly send JSON to avoid multipart parsing issues for PATCH
            const axiosConfig = {
                method: form_method,
                url: form_url,
                data: data,
                headers: {
                    'Content-Type': 'application/json'
                }
            };

            // Debug: inspect payload in browser when reproducing validation failures
            if (typeof console !== 'undefined' && console.debug) {
                console.debug('Wizard submit payload', axiosConfig);
            }

            window.axios(axiosConfig)
                .then(response => {
                    if (form_list.length != undefined) {
                        if (form_method == 'POST') {
                            if (data.default_currency == 1) {
                                form_list.forEach(item => {
                                    item.default = 0;
                                    item.default_currency = 0;
                                });
                            }

                            form_list.push({
                                "id": response.data.data.id,
                                "name": response.data.data.name,
                                "code": response.data.data.code,
                                "rate": response.data.data.rate,
                                "enabled": response.data.data.enabled != undefined ? response.data.data.enabled : 'true',
                                "default": response.data.data.default ? response.data.data.default : 0,
                                "default_currency": response.data.data.default ? response.data.data.default : 0
                            });
                        }
    
                        if (form_method == 'PATCH') {
                            // Debug: inspect server response for default currency
                            if (typeof console !== 'undefined' && console.debug) {
                                console.debug('Wizard submit response', response);
                            }

                            form_list.forEach(item => {
                                if (data.default_currency == 1) {
                                    item.default = 0;
                                    item.default_currency = 0;
                                }

                                if (item.id == form_id) {
                                    item.name = response.data.data.name;
                                    item.code = response.data.data.code;
                                    item.rate = response.data.data.rate;
                                    item.default = response.data.data.default ? response.data.data.default : 0;
                                    item.default_currency = response.data.data.default ? response.data.data.default : 0;
                                }
                            });
                        }
                    }

                    this.onSuccessMessage(response);
                }, this)
                .catch(error => {
                    this.onFailError(error);
                }, this);
        },

        onEjetItem(event, form_list, event_id) {
            form_list.forEach(function (item, index) {
                if (item.id == event_id) {
                    form_list.splice(index, 1);

                    return;
                }
            }, this);

            this.component = "";
            document.body.classList.remove("overflow-hidden");

            this.onDeleteItemMessage(event);
        },

        onFailErrorGet(field_name) {
            if (this.error_field[field_name]) {
                return this.error_field[field_name][0];
            }

            this.button_loading = false;
        },

        onFailError(error) {
            // Guard against network errors or unexpected error shapes
            if (error && error.response && error.response.data && error.response.data.errors) {
                this.error_field = error.response.data.errors;
            } else if (error && error.response && error.response.data && error.response.data.message) {
                this.$notify({
                    verticalAlign: 'bottom',
                    horizontalAlign: 'left',
                    message: error.response.data.message,
                    timeout: 5000,
                    icon: "error_outline",
                    type: 'danger',
                });
            } else {
                this.$notify({
                    verticalAlign: 'bottom',
                    horizontalAlign: 'left',
                    message: 'An unexpected error occurred. Check server logs.',
                    timeout: 5000,
                    icon: "error_outline",
                    type: 'error',
                });
            }

            this.button_loading = false;
        }
    }
}
