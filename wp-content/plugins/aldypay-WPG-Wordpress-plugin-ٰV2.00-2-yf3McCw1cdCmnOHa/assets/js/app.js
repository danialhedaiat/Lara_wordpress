class Modal {
    constructor() {
        this.main = null;
        this.modal = null;
        this.modalHeader = null;
        this.modalHeaderR1 = null;
        this.modalHeaderR2 = null;
        this.modalTitle = null;
        this.modalContent = null;
        this.modalDesc = null;
        this.modalFooter = null;

        this.cancelButton = null;
        this.okButton = null;

        this.amountElement = null;
        this.isInProgress = false;
        this.isReady = false;
        this.errorElement = null;

        this.mobile = '';
        this.cardID = '';
        this.cardPassword = '';
        this.vCode = '';
        this.currentStep = 1;
        this.walletBalance = 0;
        this.orderTotal = 0;
        this.selectedGateway = '';
        this.loginType = 'national_code';

        this.setup();
    }

    reset() {
        this.cardID = '';
        this.vCode = '';
        this.cardPassword = '';
        this.walletBalance = 0;
        this.orderTotal = 0;
        this.selectedGateway = '';
        this.loginType = 'national_code';
        this.resetFields();
        this.setInProgress(false);
        this.switchStep(1);
        // Reset radio button to national_code (checked + value)
        let defaultRadio = this.modalContent?.querySelector('.login-type-selector input[name="loginType"][value="national_code"]');
        if (defaultRadio) {
            defaultRadio.checked = true;
            defaultRadio.value = 'national_code';
        }
        let phoneRadio = this.modalContent?.querySelector('.login-type-selector input[name="loginType"][value="phone"]');
        if (phoneRadio) phoneRadio.value = 'phone';
        this.updateCardIDField();
    }

    setup() {
        this.main = document.createElement('div');
        this.main.className = 'modal-holder';

        this.modal = document.createElement('div');
        this.modal.className = 'aldypay-modal';

        this.modalHeader = document.createElement('div');
        this.modalHeader.className = 'modal-header';
        this.modalTitle = document.createElement('h2');

        let logo = document.createElement('img');
        logo.src = `${aldypay.pluginUrl}assets/img/favicon.png`;

        let headerText = document.createElement('span');
        headerText.textContent = 'به AldyPay خوش آمدید';

        this.modalTitle.appendChild(headerText);
        this.modalTitle.appendChild(logo);

        this.modalHeaderR1 = document.createElement('div');
        this.modalHeaderR1.classList.add('r1');
        this.modalHeaderR2 = document.createElement('div');
        this.modalHeaderR2.classList.add('r2');

        this.modalHeader.appendChild(this.modalTitle);
        this.modalHeader.appendChild(this.modalHeaderR1);
        this.modalHeader.appendChild(this.modalHeaderR2);

        this.modalContent = document.createElement('div');
        this.modalContent.className = 'modal-content';

        // Error message displayed inline
        this.errorElement = document.createElement('div');
        this.errorElement.className = 'aldypay-error';

        this.modalContent.appendChild(this.errorElement);

        //Step 1 content
        let stepOneElement = document.createElement('div');
        stepOneElement.classList.add('step', 'step-1');

        // Login type selector
        let loginTypeSelector = document.createElement('div');
        loginTypeSelector.className = 'login-type-selector';

        let nationalCodeLabel = document.createElement('label');
        nationalCodeLabel.className = 'login-type-option';
        let nationalCodeRadio = document.createElement('input');
        nationalCodeRadio.type = 'radio';
        nationalCodeRadio.name = 'loginType';
        nationalCodeRadio.value = 'national_code';
        nationalCodeRadio.checked = true;
        let nationalCodeSpan = document.createElement('span');
        nationalCodeSpan.textContent = 'ورود با کد ملی';
        nationalCodeLabel.appendChild(nationalCodeRadio);
        nationalCodeLabel.appendChild(nationalCodeSpan);

        let phoneLabel = document.createElement('label');
        phoneLabel.className = 'login-type-option';
        let phoneRadio = document.createElement('input');
        phoneRadio.type = 'radio';
        phoneRadio.name = 'loginType';
        phoneRadio.value = 'phone';
        let phoneSpan = document.createElement('span');
        phoneSpan.textContent = 'ورود با شماره موبایل';
        phoneLabel.appendChild(phoneRadio);
        phoneLabel.appendChild(phoneSpan);

        loginTypeSelector.appendChild(nationalCodeLabel);
        loginTypeSelector.appendChild(phoneLabel);
        stepOneElement.appendChild(loginTypeSelector);

        loginTypeSelector.addEventListener('change', (e) => {
            if (e.target.name === 'loginType') {
                this.loginType = e.target.value;
                this.updateCardIDField();
            }
        });

        this.modalFooter = document.createElement('div');
        this.modalFooter.className = 'modal-footer';

        let stepOneFields = [];
        stepOneFields.push({
            label: 'کد ملی',
            type: 'text',
            id: 'cardID',
            placeholder: 'کد ملی 10 رقمی خود را وارد کنید',
            required: true,
            onChange: (e) => {
                this.cardID = e.target.value;
            }
        });

        for (let field of stepOneFields)
            this.appendField(field, stepOneElement);

        // Store cardID field references
        this.cardIDLabel = stepOneElement.querySelector('label[for="cardID"]');
        this.cardIDInput = stepOneElement.querySelector('#cardID');

        //Step 2 content
        let stepTwoElement = document.createElement('div');
        stepTwoElement.classList.add('step', 'step-2');

        let stepTwoFields = [];
        stepTwoFields.push({
            label: 'رمز ثابت / کد تایید پیامکی',
            type: 'text',
            id: 'vCode',
            placeholder: 'رمز ثابت / کد تایید پیامکی',
            required: true,
            onChange: (e) => {
                this.cardPassword = this.vCode = e.target.value;
            }
        });

        for (let field of stepTwoFields)
            this.appendField(field, stepTwoElement);

        //Step 4 content — show balance + gateway selection if needed
        let stepFourElement = document.createElement('div');
        stepFourElement.classList.add('step', 'step-4');

        let creditElement = document.createElement('div');
        creditElement.classList.add('credit');
        creditElement.innerHTML = '<span>موجودی کیف پول:</span>';

        this.amountElement = document.createElement('strong');
        this.amountElement.textContent = '0 ریال';
        creditElement.appendChild(this.amountElement);

        let orderTotalElement = document.createElement('div');
        orderTotalElement.classList.add('order-total');
        orderTotalElement.innerHTML = '<span>جمع کل سفارش:</span>';

        this.orderTotalElement = document.createElement('strong');
        this.orderTotalElement.textContent = this.getOrderTotalInIRR()?.toLocaleString() + ' ریال';
        orderTotalElement.appendChild(this.orderTotalElement);

        // Remaining amount section
        this.remainderElement = document.createElement('div');
        this.remainderElement.classList.add('remainder');

        // Gateway selection section
        this.gatewaySection = document.createElement('div');
        this.gatewaySection.classList.add('gateway-section');
        this.gatewaySection.innerHTML = '<p class="gateway-title">روش پرداخت باقیمانده را انتخاب کنید:</p>';
        this.gatewaySection.appendChild(this.createGatewayOptions());

        stepFourElement.appendChild(creditElement);
        stepFourElement.appendChild(orderTotalElement);
        stepFourElement.appendChild(this.remainderElement);
        stepFourElement.appendChild(this.gatewaySection);

        this.modalContent.appendChild(stepOneElement);
        this.modalContent.appendChild(stepTwoElement);
        this.modalContent.appendChild(stepFourElement);

        this.cancelButton = document.createElement('button');
        this.cancelButton.classList.add('btn-cancel');
        this.cancelButton.textContent = 'انصراف';
        this.cancelButton.addEventListener('click', () => {
            this.hide();
        });
        this.okButton = document.createElement('button');
        this.okButton.classList.add('btn-submit');
        this.okButton.textContent = 'تایید';
        this.okButton.addEventListener('click', (e) => {
            e.preventDefault();
            this.triggerStepCallback(this.currentStep, e);
        });
        this.modalFooter.appendChild(this.cancelButton);
        this.modalFooter.appendChild(this.okButton);

        this.modal.appendChild(this.modalHeader);
        this.modal.appendChild(this.modalContent);
        this.modal.appendChild(this.modalFooter);
        this.main.appendChild(this.modal);
        document.body.appendChild(this.main);
    }

    createGatewayOptions() {
        let container = document.createElement('div');
        container.className = 'gateway-options';

        let gateways = aldypay.gateways || [];

        if (gateways.length === 0) {
            container.innerHTML = '<p class="no-gateways">هیچ درگاه پرداخت دیگری فعال نیست.</p>';
            return container;
        }

        gateways.forEach((gw, index) => {
            let label = document.createElement('label');
            label.className = 'gateway-option';

            let radio = document.createElement('input');
            radio.type = 'radio';
            radio.name = 'secondary_gateway';
            radio.value = gw.id;
            if (index === 0) radio.checked = true;

            let span = document.createElement('span');
            span.textContent = gw.title;

            label.appendChild(radio);
            label.appendChild(span);
            container.appendChild(label);
        });

        // Set default selected
        this.selectedGateway = gateways[0]?.id || '';

        container.addEventListener('change', (e) => {
            if (e.target.name === 'secondary_gateway') {
                this.selectedGateway = e.target.value;
            }
        });

        return container;
    }

    appendField(field, parent) {
        let formGroup = document.createElement('div');
        formGroup.className = 'field';
        let label = document.createElement('label');
        label.htmlFor = field.id;
        label.textContent = `${field.emoji ? String.fromCodePoint(field.emoji) : ''} ${field.label} :`;
        let input = document.createElement('input');
        input.type = field.type;
        input.id = field.id;
        input.placeholder = field.placeholder;
        input.required = field.required;
        input.addEventListener('input', field.onChange || function () { });
        formGroup.appendChild(label);
        formGroup.appendChild(input);
        parent.appendChild(formGroup);
    }

    setInProgress(value, btnText = String.fromCodePoint(0x23F3)) {
        this.isInProgress = value;
        if (value) {
            this.okButton.disabled = true;
            this.okButton.textContent = btnText;
        } else {
            this.okButton.disabled = false;
            this.okButton.textContent = btnText;
        }
    }

    updateCardIDField() {
        if (!this.cardIDLabel || !this.cardIDInput) return;
        this.hideError();
        if (this.loginType === 'phone') {
            this.cardIDLabel.textContent = 'شماره موبایل :';
            this.cardIDInput.placeholder = 'شماره موبایل خود را وارد کنید';
        } else {
            this.cardIDLabel.textContent = 'کد ملی :';
            this.cardIDInput.placeholder = 'کد ملی 10 رقمی خود را وارد کنید';
        }
        this.cardIDInput.value = '';
        this.cardID = '';
    }

    getOrderTotalInIRR() {
        let el = document.querySelector('.order-total .amount');
        if (!el) {
            el = document.querySelector('.woocommerce-Price-amount.amount');
        }

        if (!el) return null;

        const text = el.innerText.trim();
        const numeric = text.replace(/[^0-9]/g, '');
        let currency = '';
        if (text.includes('تومان')) {
            currency = 'تومان';
        } else if (text.includes('ریال')) {
            currency = 'ریال';
        }
        return currency == 'تومان' ? parseInt(numeric, 10) * 10 : parseInt(numeric, 10);
    }

    async triggerStepCallback(step, e) {
        switch (step) {
            case 1:
                this.hideError();
                let checkedRadio = this.modalContent?.querySelector('.login-type-selector input[name="loginType"]:checked');
                if (checkedRadio) this.loginType = checkedRadio.value;
                let cardValue = this.cardIDInput ? this.cardIDInput.value : this.cardID;
                if (this.loginType === 'national_code') {
                    if (!/^\d{10}$/.test(cardValue)) {
                        this.showError('کد ملی باید 10 رقم باشد');
                        return;
                    }
                } else {
                    if (!/^09\d{9}$/.test(cardValue)) {
                        this.showError('شماره موبایل باید با 09 شروع شده و 11 رقم باشد');
                        return;
                    }
                }
                this.cardID = cardValue;
                this.setInProgress(true);
                try {
                    await this.request({
                        action: 'amc_sendOTP',
                        cardID: this.cardID,
                        loginType: this.loginType
                    });
                    this.setInProgress(false);
                    this.switchStep(2);
                } catch (error) {
                    this.showError(error);
                    this.setInProgress(false, `${String.fromCodePoint(0x1F504)} تلاش مجدد`);
                }
                return;

            case 2:
                if (!/^\d+$/.test(this.vCode) || this.vCode.length < 4) {
                    this.showError('کد تایید معتبر نمی باشد');
                    return;
                }
                this.setInProgress(true);
                try {
                    let result = await this.request({
                        action: 'amc_verifyOTP',
                        cardID: this.cardID,
                        vCode: this.vCode,
                        loginType: this.loginType
                    });
                    this.walletBalance = result.balance.value;
                    this.orderTotal = this.getOrderTotalInIRR() || 0;
                    this.amountElement.textContent = `${result.balance.formatted} ${result.currency.symbol}`;
                    this.setInProgress(false);
                    this.switchStep(4);
                } catch (error) {
                    this.showError(error.message || 'خطای ناشناخته');
                    this.setInProgress(false, `${String.fromCodePoint(0x1F504)} تلاش مجدد`);
                }
                return;

            case 4:
                if (this.walletBalance >= this.orderTotal) {
                    // Full wallet payment
                    this.submitForm();
                } else {
                    // Partial — ensure a gateway is selected
                    if (!this.selectedGateway) {
                        this.showError('لطفا یک روش پرداخت انتخاب کنید.');
                        return;
                    }
                    this.submitForm();
                }
                return;
        }
    }

    submitForm() {
        this.setInProgress(true);
        let form = document.querySelector('form.checkout');
        let isOrderPayPage = false;

        if (!form) {
            form = document.querySelector('#order_review');
            isOrderPayPage = true;
        }

        let cardIdElement = document.createElement('input');
        cardIdElement.type = 'hidden';
        cardIdElement.name = 'cardID';
        cardIdElement.value = this.cardID;
        form.appendChild(cardIdElement);

        let cardPassElement = document.createElement('input');
        cardPassElement.type = 'hidden';
        cardPassElement.name = 'cardPassword';
        cardPassElement.value = this.cardPassword;
        form.appendChild(cardPassElement);

        let loginTypeElement = document.createElement('input');
        loginTypeElement.type = 'hidden';
        loginTypeElement.name = 'aldypay_login_type';
        loginTypeElement.value = this.loginType;
        form.appendChild(loginTypeElement);

        // Include secondary gateway if needed
        if (this.walletBalance < this.orderTotal && this.selectedGateway) {
            let gatewayElement = document.createElement('input');
            gatewayElement.type = 'hidden';
            gatewayElement.name = 'aldypay_secondary_gateway';
            gatewayElement.value = this.selectedGateway;
            form.appendChild(gatewayElement);
        }

        this.isReady = true;
        if (isOrderPayPage) {
            form.submit();
        } else {
            form.querySelector('button[name="woocommerce_checkout_place_order"]').click();
        }
    }

    show() {
        this.main.classList.add('o');
    }

    hide() {
        if (this.isInProgress && !this.isReady) {
            if (confirm('آیا مطمئن هستید؟')) {
                this.main.classList.remove('o');
            }
        } else {
            this.main.classList.remove('o');
        }
    }

    switchStep(step) {
        this.hideError();
        this.currentStep = step;
        const steps = this.modalContent.querySelectorAll('.step');
        steps.forEach(s => s.classList.remove('c'));
        this.modalContent.querySelector(`.step-${step}`)?.classList.add('c');

        switch (this.currentStep) {
            case 1:
                this.okButton.textContent = `${String.fromCodePoint(0x1F4E8)} ارسال رمز پیامکی`;
                this.modalHeaderR1.textContent = `${String.fromCodePoint(0x26A1)} بررسی اطلاعات`;
                this.modalHeaderR2.textContent = `${String.fromCodePoint(0x2139, 0xFE0F)} لطفا نوع ورود و کد ملی / شماره موبایل خود را وارد کنید`;
                break;
            case 2:
                this.okButton.textContent = `${String.fromCodePoint(0x2705)} تایید`;
                this.modalHeaderR1.textContent = `${String.fromCodePoint(0x26A1)} کد تایید`;
                this.modalHeaderR2.textContent = `${String.fromCodePoint(0x2139, 0xFE0F)} در صورتی که رمز ثابت ندارید، یک sms حاوی کد تایید برایتان ارسال شده است، لطفا کد را وارد کنید.`;
                break;
            case 4: {
                // Sync selectedGateway from the DOM (reset() wipes it)
                let checkedRadio = this.modalContent.querySelector('.gateway-options input[name="secondary_gateway"]:checked');
                this.selectedGateway = checkedRadio ? checkedRadio.value : '';

                this.modalHeaderR1.textContent = `${String.fromCodePoint(0x1F4B3)} پرداخت`;
                if (this.walletBalance >= this.orderTotal) {
                    this.okButton.textContent = `${String.fromCodePoint(0x1F680)} پرداخت از کیف پول`;
                    this.modalHeaderR2.textContent = `${String.fromCodePoint(0x2705)} موجودی کیف پول کافی می‌باشد`;
                    this.remainderElement.style.display = 'none';
                    this.gatewaySection.style.display = 'none';
                } else {
                    let remainder = this.orderTotal - this.walletBalance;
                    this.remainderElement.innerHTML = `<span>باقیمانده: <strong>${remainder.toLocaleString()} ریال</strong></span>`;
                    this.remainderElement.style.display = 'flex';
                    this.gatewaySection.style.display = 'block';
                    this.okButton.textContent = `${String.fromCodePoint(0x1F680)} پرداخت`;
                    this.modalHeaderR2.textContent = `${String.fromCodePoint(0x2139, 0xFE0F)} موجودی کیف پول کافی نیست. لطفا روش پرداخت باقیمانده را انتخاب کنید.`;
                }
                break;
            }
        }
    }

    resetFields() {
        if (this.modalContent == null)
            return;
        this.modalContent.querySelectorAll('.step input').forEach(input => {
            if (input.closest('.gateway-options')) return;
            if (input.closest('.login-type-selector')) return;
            input.value = '';
        });
    }

    showError(text) {
        this.errorElement.textContent = text;
        this.errorElement.classList.add('visible');
        this.errorElement.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    hideError() {
        this.errorElement.textContent = '';
        this.errorElement.classList.remove('visible');
    }

    async request(data) {
        const formData = new URLSearchParams();
        formData.append('_ajax_nonce', aldypay.nonce);
        for (const key in data) {
            formData.append(key, data[key]);
        }
        const response = await fetch(woocommerce_params.ajax_url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
            },
            body: formData.toString()
        });

        if (!response.ok) {
            const err = new Error(`HTTP error! Status: ${response.status}`);
            err.toString = function () {
                return this.message;
            };
            throw err;
        }

        const result = await response.json();

        if (!result.success) {
            const err = new Error(result.data?.message || "خطا در ارتباط با سرور");
            err.toString = function () {
                return this.message;
            };
            throw err;
        }

        return result.data;
    }
}

jQuery(document).ready(function ($) {
    var inquiryModal = new Modal();
    $('form.checkout').on('checkout_place_order', function (e) {
        var selectedGateway = $('input[name="payment_method"]:checked').val();
        if (selectedGateway === 'aldypay') {
            if (inquiryModal.isReady) {
                return true;
            }
            e.preventDefault();
            let phone = $('#billing_phone').val();
            if (!/^(\+98|0)?9\d{9}$/.test(phone)) {
                if (!$('.aldypay-phone-error').length) {
                    let err = $('<div class="aldypay-phone-error">شماره تلفن همراه نامعتبر است. لطفاً شماره تلفن خود را به درستی وارد کنید.</div>');
                    $('#billing_phone_field').append(err);
                }
                return false;
            } else {
                $('.aldypay-phone-error').remove();
            }
            inquiryModal.reset();
            inquiryModal.mobile = phone;
            inquiryModal.show();
            return false;
        }
        inquiryModal.hide();
        return true;
    });

    $(document).on('submit', '#order_review', function (e) {
        var selectedGateway = $('input[name="payment_method"]:checked').val();
        if (selectedGateway === 'aldypay') {
            if (inquiryModal.isReady) {
                return true;
            }
            e.preventDefault();
            inquiryModal.reset();
            inquiryModal.show();
            return false;
        }
        inquiryModal.hide();
        return true;
    });
});
