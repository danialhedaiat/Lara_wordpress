<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


function Load_CardtoCard_Gateway() {

	if ( class_exists( 'WC_Payment_Gateway' ) && ! class_exists( 'WC_Gateway_CardtoCard' ) && ! function_exists( 'Woocommerce_Add_CardtoCard_Gateway' ) ) {

		add_filter( 'woocommerce_payment_gateways', 'Woocommerce_Add_CardtoCard_Gateway' );
		function Woocommerce_Add_CardtoCard_Gateway( $methods ) {
			$methods[] = 'WC_Gateway_CardtoCard';

			return $methods;
		}

		if ( ! defined( 'CARDTOCARD_ID' ) ) {
			define( 'CARDTOCARD_ID', 'cardtocard' );
		}

		class WC_Gateway_CardtoCard extends WC_Payment_Gateway {

			private $author;

			public $payment_methods;
			public $account_details;

			public $cardtocard_to;
			public $cardtocard_from;
			public $cardtocard_date;
			public $cardtocard_time;
			public $cardtocard_note;
			public $cardtocard_bank;
			public $cardtocard_card;
			public $cardtocard_trans;
			public $cardtocard_price;
			public $hold_stock_minutes;

			public $message_part_one;
			public $message_part_two;
			public $message_part_three;

			public $message_submit;

			public function __construct() {

				//by Woocommerce.ir
				$this->author = 'Woocommerce.ir';
				//by Woocommerce.ir

				$this->id                 = CARDTOCARD_ID;
				$this->method_title       = __( 'کارت به کارت', 'wc_cardtocard' );
				$this->method_description = __( 'افزونه کارت به کارت ووکامرس', 'wc_cardtocard' );
				$this->icon               = apply_filters( 'WC_CardtoCard_logo', WP_PLUGIN_URL . "/" . plugin_basename( dirname( __FILE__ ) ) . '/assets/images/logo.png' );
				$this->has_fields         = false;

				$this->init_form_fields();
				$this->init_settings();

				$this->title       = $this->settings['title'];
				$this->description = $this->settings['description'];

				$this->account_details = get_option( 'woocommerce_cardtocard_accounts',
					array(
						array(
							'bank_name'           => $this->get_option( 'bank_name' ),
							'account_name'        => $this->get_option( 'account_name' ),
							'account_number'      => $this->get_option( 'account_number' ),
							'account_card_number' => $this->get_option( 'account_card_number' ),
							'account_iban'        => $this->get_option( 'account_iban' )
						)
					)
				);

				$this->cardtocard_to    = $this->settings['cardtocard_to'];
				$this->payment_methods  = $this->settings['payment_methods'];
				$this->cardtocard_date  = $this->settings['cardtocard_date'];
				$this->cardtocard_time  = $this->settings['cardtocard_time'];
				$this->cardtocard_note  = $this->settings['cardtocard_note'];
				$this->cardtocard_bank  = $this->settings['cardtocard_bank'];
				$this->cardtocard_card  = $this->settings['cardtocard_card'];
				$this->cardtocard_from  = $this->settings['cardtocard_from'];
				$this->cardtocard_trans = $this->settings['cardtocard_trans'];
				$this->cardtocard_price = $this->settings['cardtocard_price'];

				if ( ! empty( $this->settings['hold_stock_minutes'] ) ) {
					$this->hold_stock_minutes = $this->settings['hold_stock_minutes'];
				}

				$this->message_part_one   = $this->settings['message_part_one'];
				$this->message_part_two   = $this->settings['message_part_two'];
				$this->message_part_three = $this->settings['message_part_three'];
				$this->message_submit     = $this->settings['message_submit'];

				if ( defined( 'WOOCOMMERCE_VERSION' ) && version_compare( WOOCOMMERCE_VERSION, '2.0.0', '>=' ) ) {
					add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array(
						$this,
						'process_admin_options'
					) );
					add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array(
						$this,
						'save_account_details'
					) );
				} else {
					add_action( 'woocommerce_update_options_payment_gateways', array(
						$this,
						'process_admin_options'
					) );
					add_action( 'woocommerce_update_options_payment_gateways', array( $this, 'save_account_details' ) );
				}

				add_action( 'woocommerce_receipt_' . $this->id . '', array( $this, 'process_payment_' ) );
				add_action( 'woocommerce_admin_order_data_after_billing_address', array(
					$this,
					'order_details'
				), 10, 1 );
			}

			public function admin_options() {
				do_action( 'WC_CardtoCard_Gateway_Payment_Actions', $this->author );
				parent::admin_options();
			}

			public function init_form_fields() {
				$form_fields = array(
					'base_confing'    => array(
						'title'       => __( 'تنظیمات پایه ای', 'wc_cardtocard' ),
						'type'        => 'title',
						'description' => '',
					),
					'enabled'         => array(
						'title'       => __( 'فعالسازی/غیرفعالسازی', 'wc_cardtocard' ),
						'type'        => 'checkbox',
						'label'       => __( 'فعالسازی درگاه کارت به کارت', 'wc_cardtocard' ),
						'description' => __( 'برای فعالسازی روش کارت به کارت باید چک باکس را تیک بزنید', 'wc_cardtocard' ),
						'default'     => 'no',
						'desc_tip'    => true,
					),
					'title'           => array(
						'title'       => __( 'عنوان درگاه', 'wc_cardtocard' ),
						'type'        => 'text',
						'description' => __( 'عنوان درگاه که در طی خرید به مشتری نمایش داده میشود', 'wc_cardtocard' ),
						'default'     => __( 'کارت به کارت', 'wc_cardtocard' ),
						'desc_tip'    => true,
					),
					'description'     => array(
						'title'       => __( 'توضیحات درگاه', 'wc_cardtocard' ),
						'type'        => 'text',
						'desc_tip'    => true,
						'description' => __( 'توضیحاتی که در طی عملیات پرداخت برای درگاه نمایش داده خواهد شد', 'wc_cardtocard' ),
						'default'     => __( 'پرداخت کارت به کارت به وسیله کلیه کارت های عضو شتاب', 'wc_cardtocard' )
					),
					'payment_methods' => array(
						'title'             => __( 'روش های پرداخت', 'wc_cardtocard' ),
						'type'              => 'multiselect',
						'class'             => 'wc-enhanced-select',
						'css'               => 'width: 450px;',
						'description'       => __( 'روش های کارت به کارت یا واریز به حساب (فیش)', 'wc_cardtocard' ),
						'options'           => array(
							'shetab' => __( 'کارت به کارت', 'wc_cardtocard' ),
							'hesab'  => __( 'واریز به حساب یا فیش', 'wc_cardtocard' ),
							'paya'   => __( 'واریز پایا', 'wc_cardtocard' )
						),
						'desc_tip'          => true,
						'custom_attributes' => array(
							'data-placeholder' => __( 'روش های دلخواه را انتخاب کنید', 'wc_cardtocard' )
						),
						'default'           => array( 'shetab' ),
					),

					'message_part_one' => array(
						'title'       => __( 'متن قبل از جدول حساب های بانکی', 'wc_cardtocard' ),
						'type'        => 'textarea',
						'description' => __( 'شورت کد های مورد استفاده در پیام ها ، {link} : لینک صفحه واریز', 'wc_cardtocard' ),
						'desc_tip'    => true,
						'default'     => __( 'با تشکر از سفارش شما ، شما به مدت x ساعت فرصت دارید تا هزینه سفارش را واریز نمایید. پس از واریز میتوانید از طریق بخش سفارشات یا لینک {link} مجددا به همین صفحه دسترسی داشته باشید.', 'wc_cardtocard' ),
					),

					'hold_stock_minutes' => array(
						'title'             => __( 'نگهداری موجودی (دقیقه)', 'wc_cardtocard' ),
						'description'       => __( 'نگهداری موجودی برای x دقیقه به این معنی است که در صورتی که سفارش در حال « پرداخت نشده » است، به مدت x دقیقه سفارش قابل انجام است و بعد از آن لغو خواهد شد. خالی گذاشتن به معنی غیرفعال بودن این امکان است', 'wc_cardtocard' ),
						'type'              => 'number',
						'custom_attributes' => array(
							'min'  => 0,
							'step' => 1
						),
						'css'               => 'width: 80px;',
						'default'           => '60',
					),

					'account_details' => array(
						'type' => 'account_details'
					),

					'message_part_two'   => array(
						'title'       => __( 'متن بعد از جدول حساب های بانکی', 'wc_cardtocard' ),
						'type'        => 'textarea',
						'description' => __( '', 'wc_cardtocard' ),
						'desc_tip'    => true,
						'default'     => __( '', 'wc_cardtocard' ),
					),
					'field_confing'      => array(
						'title'       => __( 'تنظیمات فیلد ها', 'wc_cardtocard' ),
						'type'        => 'title',
						'description' => '',
					),
					'cardtocard_from'    => array(
						'title'       => __( 'فیلد "شماره شبا/شماره حساب/شماره کارت" واریز کننده', 'wc_cardtocard' ),
						'type'        => 'select',
						'class'       => 'wc-enhanced-select',
						'css'         => 'width: 450px;',
						'description' => __( '', 'wc_cardtocard' ),
						'options'     => array(
							'no'       => __( 'عدم نمایش', 'wc_cardtocard' ),
							'required' => __( 'نمایش و اجباری', 'wc_cardtocard' ),
							'optional' => __( 'نمایش و اختیاری', 'wc_cardtocard' )
						),
						'desc_tip'    => true,
						'default'     => 'required',
					),
					'cardtocard_card'    => array(
						'title'       => __( 'نوع فیلد "شماره کارت" واریز کننده', 'wc_cardtocard' ),
						'type'        => 'select',
						'class'       => 'wc-enhanced-select',
						'css'         => 'width: 450px;',
						'description' => __( '', 'wc_cardtocard' ),
						'options'     => array(
							'4'   => __( '4 رقم آخر شماره کارت', 'wc_cardtocard' ),
							'8'   => __( '8 رقم آخر شماره کارت', 'wc_cardtocard' ),
							'12'  => __( '12 رقم آخر شماره کارت', 'wc_cardtocard' ),
							'16'  => __( '16 رقم کامل شماره کارت', 'wc_cardtocard' ),
							'8-4' => __( '8 رقم اول و 4 رقم آخر', 'wc_cardtocard' )
						),
						'desc_tip'    => true,
						'default'     => '16',
					),
					'cardtocard_to'      => array(
						'title'       => __( 'فیلد "واریز شده به"', 'wc_cardtocard' ),
						'type'        => 'select',
						'class'       => 'wc-enhanced-select',
						'css'         => 'width: 450px;',
						'description' => __( '', 'wc_cardtocard' ),
						'options'     => array(
							'no'       => __( 'عدم نمایش', 'wc_cardtocard' ),
							'required' => __( 'نمایش و اجباری', 'wc_cardtocard' ),
							'optional' => __( 'نمایش و اختیاری', 'wc_cardtocard' )
						),
						'desc_tip'    => true,
						'default'     => 'required',
					),
					'cardtocard_bank'    => array(
						'title'       => __( 'فیلد "بانک پرداخت کننده"', 'wc_cardtocard' ),
						'type'        => 'select',
						'class'       => 'wc-enhanced-select',
						'css'         => 'width: 450px;',
						'description' => __( '', 'wc_cardtocard' ),
						'options'     => array(
							'no'       => __( 'عدم نمایش', 'wc_cardtocard' ),
							'required' => __( 'نمایش و اجباری', 'wc_cardtocard' ),
							'optional' => __( 'نمایش و اختیاری', 'wc_cardtocard' )
						),
						'desc_tip'    => true,
						'default'     => 'required',
					),
					'cardtocard_trans'   => array(
						'title'       => __( 'فیلد "شناسه پیگیری"', 'wc_cardtocard' ),
						'type'        => 'select',
						'class'       => 'wc-enhanced-select',
						'css'         => 'width: 450px;',
						'description' => __( '', 'wc_cardtocard' ),
						'options'     => array(
							'no'       => __( 'عدم نمایش', 'wc_cardtocard' ),
							'required' => __( 'نمایش و اجباری', 'wc_cardtocard' ),
							'optional' => __( 'نمایش و اختیاری', 'wc_cardtocard' )
						),
						'desc_tip'    => true,
						'default'     => 'required',
					),
					'cardtocard_price'   => array(
						'title'       => __( 'فیلد "مبلغ"', 'wc_cardtocard' ),
						'type'        => 'select',
						'class'       => 'wc-enhanced-select',
						'css'         => 'width: 450px;',
						'description' => __( '', 'wc_cardtocard' ),
						'options'     => array(
							'no'       => __( 'عدم نمایش', 'wc_cardtocard' ),
							'required' => __( 'نمایش و اجباری', 'wc_cardtocard' ),
							'optional' => __( 'نمایش و اختیاری', 'wc_cardtocard' )
						),
						'desc_tip'    => true,
						'default'     => 'required',
					),
					'cardtocard_date'    => array(
						'title'       => __( 'فیلد "تاریخ"', 'wc_cardtocard' ),
						'type'        => 'select',
						'class'       => 'wc-enhanced-select',
						'css'         => 'width: 450px;',
						'description' => __( '', 'wc_cardtocard' ),
						'options'     => array(
							'no'       => __( 'عدم نمایش', 'wc_cardtocard' ),
							'required' => __( 'نمایش و اجباری', 'wc_cardtocard' ),
							'optional' => __( 'نمایش و اختیاری', 'wc_cardtocard' )
						),
						'desc_tip'    => true,
						'default'     => 'required',
					),
					'cardtocard_time'    => array(
						'title'       => __( 'فیلد "ساعت"', 'wc_cardtocard' ),
						'type'        => 'select',
						'class'       => 'wc-enhanced-select',
						'css'         => 'width: 450px;',
						'description' => __( '', 'wc_cardtocard' ),
						'options'     => array(
							'no'       => __( 'عدم نمایش', 'wc_cardtocard' ),
							'required' => __( 'نمایش و اجباری', 'wc_cardtocard' ),
							'optional' => __( 'نمایش و اختیاری', 'wc_cardtocard' )
						),
						'desc_tip'    => true,
						'default'     => 'required',
					),
					'cardtocard_note'    => array(
						'title'       => __( 'فیلد "توضیحات"', 'wc_cardtocard' ),
						'type'        => 'select',
						'class'       => 'wc-enhanced-select',
						'css'         => 'width: 450px;',
						'description' => __( '', 'wc_cardtocard' ),
						'options'     => array(
							'no'       => __( 'عدم نمایش', 'wc_cardtocard' ),
							'required' => __( 'نمایش و اجباری', 'wc_cardtocard' ),
							'optional' => __( 'نمایش و اختیاری', 'wc_cardtocard' )
						),
						'desc_tip'    => true,
						'default'     => 'required',
					),
					'message_part_three' => array(
						'title'       => __( 'متن بعد از فیلد ها', 'wc_cardtocard' ),
						'type'        => 'textarea',
						'description' => __( '', 'wc_cardtocard' ),
						'desc_tip'    => true,
						'default'     => __( '', 'wc_cardtocard' ),
					),
					'message_submit'     => array(
						'title'       => __( 'متن بعد از پرداخت', 'wc_cardtocard' ),
						'type'        => 'textarea',
						'description' => __( 'شورت کد های مورد استفاده در پیام ها ، {order_id} : شماره سفارش', 'wc_cardtocard' ),
						'desc_tip'    => true,
						'default'     => __( 'پرداخت شما ثبت شده است و نیازمند بررسی می باشد. شماره سفارش شما: {order_id}', 'wc_cardtocard' ),
					),
				);

				if ( get_option( 'woocommerce_manage_stock' ) != 'yes' ) {
					unset( $form_fields['hold_stock_minutes'] );
				}

				$this->form_fields = apply_filters( 'WC_CardtoCard_Config', $form_fields );
			}

			public function generate_account_details_html() {

				ob_start();
				?>
                <tr valign="top">
                    <th scope="row" class="titledesc"><?php _e( 'جزییات حساب بانکی', 'wc_cardtocard' ); ?></th>
                    <td class="forminp" id="cardtocard_accounts">
                        <table class="widefat wc_input_table sortable" cellspacing="0">
                            <thead>
                            <tr>
                                <th class="sort">&nbsp;</th>
                                <th><?php _e( 'نام بانک', 'wc_cardtocard' ); ?></th>
                                <th><?php _e( 'نام صاحب حساب', 'wc_cardtocard' ); ?></th>
                                <th><?php _e( 'شماره حساب', 'wc_cardtocard' ); ?></th>
                                <th><?php _e( 'شماره کارت', 'wc_cardtocard' ); ?></th>
                                <th><?php _e( 'شماره شبا', 'wc_cardtocard' ); ?></th>
                            </tr>
                            </thead>
                            <tbody class="accounts">
							<?php
							$i = - 1;
							if ( $this->account_details ) {
								foreach ( $this->account_details as $account ) {
									$i ++;

									$account['account_iban'] = ! empty( $account['account_iban'] ) ? $account['account_iban'] : 'IR';

									echo '<tr class="account">
											<td class="sort"></td>
											<td><input type="text" style="width: 100%;" value="' . esc_attr( wp_unslash( $account['bank_name'] ) ) . '" name="cardtocard_bank_name[' . $i . ']" /></td>
											<td><input type="text" style="width: 100%;" value="' . esc_attr( wp_unslash( $account['account_name'] ) ) . '" name="cardtocard_account_name[' . $i . ']" /></td>
											<td><input type="text" style="text-align:left; width: 100%;" value="' . esc_attr( $account['account_number'] ) . '" name="cardtocard_account_number[' . $i . ']" /></td>
											<td><input type="text" style="text-align:left; width: 100%;" value="' . esc_attr( $account['account_card_number'] ) . '" name="cardtocard_account_card_number[' . $i . ']" /></td>
											<td><input type="text" style="text-align:left; width: 100%;" value="' . esc_attr( $account['account_iban'] ) . '" name="cardtocard_account_iban[' . $i . ']" /></td>
										</tr>';
								}
							}
							?>
                            </tbody>
                            <tfoot>
                            <tr>
                                <th colspan="7">
                                    <a href="#" class="add button">
										<?php _e( '+ افزودن حساب کاربری', 'wc_cardtocard' ); ?>
                                    </a>
                                    <a href="#" class="remove_rows button">
										<?php _e( 'پاک کردن حساب کاربری های انتخاب شده', 'wc_cardtocard' ); ?>
                                    </a>
                                </th>
                            </tr>
                            </tfoot>
                        </table>

                        <script type="text/javascript">
                            jQuery(function () {
                                jQuery('#cardtocard_accounts').on('click', 'a.add', function () {
                                    var size = jQuery('#cardtocard_accounts tbody .account').size();
                                    jQuery('<tr class="account">\
											<td class="sort"></td>\
											<td><input type="text" style="width: 100%;" name="cardtocard_bank_name[' + size + ']" /></td>\
											<td><input type="text" style="width: 100%;" name="cardtocard_account_name[' + size + ']" /></td>\
											<td><input type="text" style="text-align:left; width: 100%;" name="cardtocard_account_number[' + size + ']" /></td>\
											<td><input type="text" style="text-align:left; width: 100%;" name="cardtocard_account_card_number[' + size + ']" /></td>\
											<td><input type="text" style="text-align:left; width: 100%;" name="cardtocard_account_iban[' + size + ']" value="IR" /></td>\
										</tr>').appendTo('#cardtocard_accounts table tbody');
                                    return false;
                                });
                            });
                        </script>
                    </td>
                </tr>
				<?php
				return ob_get_clean();
			}

			public function save_account_details() {

				$accounts = array();

				if ( isset( $_POST['cardtocard_account_name'] ) ) {

					$bank_names           = array_map( 'wc_clean', $_POST['cardtocard_bank_name'] );
					$account_names        = array_map( 'wc_clean', $_POST['cardtocard_account_name'] );
					$account_numbers      = array_map( 'wc_clean', $_POST['cardtocard_account_number'] );
					$account_card_numbers = array_map( 'wc_clean', $_POST['cardtocard_account_card_number'] );
					$account_ibans        = array_map( 'wc_clean', $_POST['cardtocard_account_iban'] );

					foreach ( $account_names as $i => $name ) {
						if ( ! isset( $account_names[ $i ] ) ) {
							continue;
						}

						$accounts[] = array(
							'bank_name'           => $bank_names[ $i ],
							'account_name'        => $account_names[ $i ],
							'account_number'      => $account_numbers[ $i ],
							'account_card_number' => $account_card_numbers[ $i ],
							'account_iban'        => $account_ibans[ $i ]
						);
					}
				}

				update_option( 'woocommerce_cardtocard_accounts', $accounts );

				if ( isset( $_POST['woocommerce_cardtocard_enabled'] ) && in_array( $_POST['woocommerce_cardtocard_enabled'], array(
						'yes',
						'1'
					) ) ) {
					self::cardtocard_activation();
				} else {
					self::cardtocard_deactivation();
				}

			}

			private static function cardtocard_option( $key = '', $default = '' ) {

				$settings = get_option( 'woocommerce_' . CARDTOCARD_ID . '_settings', $default );
				$settings = (object) $settings;

				if ( ! empty( $key ) ) {
					return isset( $settings->$key ) ? $settings->$key : '';
				} else {
					return $settings;
				}
			}


			public function process_payment( $order_id ) {
				$order = new WC_Order( $order_id );

				return array(
					'result'   => 'success',
					'redirect' => $order->get_checkout_payment_url( true )
				);
			}


			public function process_payment_( $order_id ) {

				if ( empty( $this->account_details ) ) {
					wc_add_notice( __( 'هیچ شماره حساب بانکی ای برای پرداخت وجود ندارد.', 'wc_cardtocard' ), 'error' );

					return;
				}

				if ( empty( $this->payment_methods ) ) {
					wc_add_notice( __( 'روش پرداختی تعیین نشده است.', 'wc_cardtocard' ), 'error' );

					return;
				}

				$method = $this->payment_methods;

				global $woocommerce;
				$order = new WC_Order( $order_id );

				$action = $this->author;
				do_action( 'WC_CardtoCard_Gateway_Payment_Actions', $action );

				$price = method_exists( $order, 'get_total' ) ? $order->get_total() : intval( $order->order_total );

				$currency = method_exists( $order, 'get_currency' ) ? $order->get_currency() : $order->get_order_currency();
				$currency = get_woocommerce_currency_symbol( $currency );


				$months = array(
					'01' => __( 'فروردین', 'wc_cardtocard' ),
					'02' => __( 'اردیبهشت', 'wc_cardtocard' ),
					'03' => __( 'خرداد', 'wc_cardtocard' ),
					'04' => __( 'تیر', 'wc_cardtocard' ),
					'05' => __( 'مرداد', 'wc_cardtocard' ),
					'06' => __( 'شهریور', 'wc_cardtocard' ),
					'07' => __( 'مهر', 'wc_cardtocard' ),
					'08' => __( 'آبان', 'wc_cardtocard' ),
					'09' => __( 'آذر', 'wc_cardtocard' ),
					'10' => __( 'دی', 'wc_cardtocard' ),
					'11' => __( 'بهمن', 'wc_cardtocard' ),
					'12' => __( 'اسفند', 'wc_cardtocard' )
				);

				?>
                <div class="woocommerce cardtocard">

					<?php echo ! empty( $this->message_part_one ) ? self::replace( $this->message_part_one, $order_id ) : ''; ?>

                    <h2><?php _e( 'اطلاعات واریز', 'wc_cardtocard' ) ?></h2>

                    <table class="cardtocard-table" id="cardtocard-table" cellspacing="0">
                        <thead>
                        <tr>
                            <th><?php _e( 'نام بانک', 'wc_cardtocard' ); ?></th>
                            <th><?php _e( 'نام صاحب حساب', 'wc_cardtocard' ); ?></th>

							<?php if ( in_array( 'hesab', $method ) ) { ?>
                                <th><?php _e( 'شماره حساب', 'wc_cardtocard' ); ?></th>
							<?php } ?>

							<?php if ( in_array( 'shetab', $method ) ) { ?>
                                <th><?php _e( 'شماره کارت', 'wc_cardtocard' ); ?></th>
							<?php } ?>

							<?php if ( in_array( 'paya', $method ) ) { ?>
                                <th><?php _e( 'شماره شبا', 'wc_cardtocard' ); ?></th>
							<?php } ?>
                        </tr>
                        </thead>
                        <tbody class="accounts">

						<?php
						$account_numbers = $account_card_numbers = $account_ibans = array();
						foreach ( $this->account_details as $account ) {

							echo '<tr class="account">
									<td>' . esc_attr( wp_unslash( $account['bank_name'] ) ) . '</td>
									<td>' . esc_attr( wp_unslash( $account['account_name'] ) ) . '</td>';

							if ( in_array( 'hesab', $method ) ) {
								echo '<td>' . esc_attr( $account['account_number'] ) . '</td>';
							}

							if ( in_array( 'shetab', $method ) ) {
								echo '<td>' . esc_attr( $account['account_card_number'] ) . '</td>';
							}

							if ( in_array( 'paya', $method ) ) {
								echo '<td>' . esc_attr( $account['account_iban'] ) . '</td>';
							}

							echo '</tr>';

							if ( strlen( $account['account_number'] ) > 1 ) {
								$account_numbers[] = strlen( $account['account_name'] ) ? $account['account_number'] . ' (' . $account['account_name'] . ')' : $account['account_number'];
							}

							if ( strlen( $account['account_card_number'] ) > 1 ) {
								$account_card_numbers[] = strlen( $account['account_name'] ) ? $account['account_card_number'] . ' (' . $account['account_name'] . ')' : $account['account_card_number'];
							}

							if ( strlen( $account['account_iban'] ) > 1 ) {
								$account_ibans[] = strlen( $account['account_name'] ) ? $account['account_iban'] . ' (' . $account['account_name'] . ')' : $account['account_iban'];
							}
						}
						?>
                        </tbody>
                    </table>

					<?php echo ! empty( $this->message_part_two ) ? self::replace( $this->message_part_two, $order_id ) : ''; ?>

                    <div id="cardtocard-anchor"></div>
                    <form action="" method="POST" style="max-width:565px;"
                          class="cardtocard-checkout-form woocommerce-checkout" id="cardtocard-checkout-form">

						<?php //wp_nonce_field('woocommerce-submit_cardtocard');
						?>

						<?php if ( count( $method ) > 1 ) {
							$checked = ':checked';
							?>
                            <!--نوع پرداخت-->
                            <p id="cardtocard_type_select" class="form-row form-row-wide clear-both">

                                <label for="cardtocard_type"
                                       class="cardtocard_type_select_label cardtocard_field cardtocard_label">
									<?php _e( 'روش پرداخت', 'wc_cardtocard' ) ?>
                                    <abbr class="required" title="<?php _e( 'ضروری', 'wc_cardtocard' ) ?>">*</abbr>
                                </label>

								<?php if ( in_array( 'shetab', $method ) ) { ?>
                                    <label for="cardtocard_type_shetab"
                                           class="cardtocard_type_label cardtocard_type_shetab_label">
                                        <input type="radio" name="cardtocard_type" id="cardtocard_type_shetab"
                                               class="cardtocard_type"
                                               value="shetab" <?php echo $method[0] == 'shetab' ? 'checked="checked"' : '' ?>>
										<?php _e( 'کارت به کارت', 'wc_cardtocard' ) ?>
                                    </label>
								<?php } ?>

								<?php if ( in_array( 'hesab', $method ) ) { ?>
                                    <label for="cardtocard_type_hesab"
                                           class="cardtocard_type_label cardtocard_type_hesab_label">
                                        <input type="radio" name="cardtocard_type" id="cardtocard_type_hesab"
                                               class="cardtocard_type"
                                               value="hesab" <?php echo $method[0] == 'hesab' ? 'checked="checked"' : '' ?>>
										<?php _e( 'واریز به حساب', 'wc_cardtocard' ) ?>
                                    </label>
								<?php } ?>

								<?php if ( in_array( 'paya', $method ) ) { ?>
                                    <label for="cardtocard_type_paya"
                                           class="cardtocard_type_label cardtocard_type_paya_label">
                                        <input type="radio" name="cardtocard_type" id="cardtocard_type_paya"
                                               class="cardtocard_type"
                                               value="paya" <?php echo $method[0] == 'paya' ? 'checked="checked"' : '' ?>>
										<?php _e( 'واریز پایا', 'wc_cardtocard' ) ?>
                                    </label>
								<?php } ?>
                            </p>
						<?php } else { ?>
                            <input type="hidden" name="cardtocard_type" value="<?php echo $method[0] ?>">
							<?php
							$checked = '';
						} ?>

                        <!--واریز به حساب-->
						<?php if ( in_array( 'hesab', $method ) ) { ?>

							<?php if ( $this->cardtocard_to != 'no' ) { ?>
                                <p id="cardtocard_to_hesab_select" class="form-row form-row-wide clear-both">

                                    <label for="cardtocard_to_hesab"
                                           class="cardtocard_to_hesab_label cardtocard_field cardtocard_label">
										<?php _e( 'واریز شده به حساب', 'wc_cardtocard' ) ?>
										<?php if ( $this->cardtocard_to == 'required' ) { ?>
                                            <abbr class="required"
                                                  title="<?php _e( 'ضروری', 'wc_cardtocard' ) ?>">*</abbr>
										<?php } ?>
                                    </label>

                                    <select id="cardtocard_to_hesab" name="cardtocard_to_hesab"
                                            class="state_select cardtocard_to_hesab cardtocard_to_hesab_select cardtocard_field">
                                        <option value=""><?php _e( 'شماره حساب', 'wc_cardtocard' ) ?></option>
										<?php foreach ( $account_numbers as $val ) { ?>
                                            <option value="<?php echo $val ?>"><?php echo $val ?></option>
										<?php } ?>
                                    </select>

                                </p>
							<?php } ?>

							<?php if ( $this->cardtocard_from != 'no' ) { ?>
                                <p id="cardtocard_from_hesab" class="form-row form-row-wide clear-both">
                                    <label for="cardtocard_from_hesab"
                                           class="cardtocard_from_hesab_label cardtocard_field cardtocard_label">
										<?php _e( 'شماره حساب شما', 'wc_cardtocard' ) ?>
										<?php if ( $this->cardtocard_from == 'required' ) { ?>
                                            <abbr class="required"
                                                  title="<?php _e( 'ضروری', 'wc_cardtocard' ) ?>">*</abbr>
										<?php } ?>
                                    </label>
                                    <input type="text" name="cardtocard_from_hesab[]" id="cardtocard_from_hesab"
                                           class="input-text cardtocard_from_hesab cardtocard_from_hesab_focus cardtocard_field"
                                           style="float:left;width:350px;text-align:center !important;margin:5px;"
                                           value="">

                                </p>
							<?php } ?>
						<?php } ?>

                        <!--واریز به پایا-->
						<?php if ( in_array( 'paya', $method ) ) { ?>

							<?php if ( $this->cardtocard_to != 'no' ) { ?>
                                <p id="cardtocard_to_paya_select" class="form-row form-row-wide clear-both">

                                    <label for="cardtocard_to_paya"
                                           class="cardtocard_to_paya_label cardtocard_field cardtocard_label">
										<?php _e( 'واریز شده به شبا', 'wc_cardtocard' ) ?>
										<?php if ( $this->cardtocard_to == 'required' ) { ?>
                                            <abbr class="required"
                                                  title="<?php _e( 'ضروری', 'wc_cardtocard' ) ?>">*</abbr>
										<?php } ?>
                                    </label>

                                    <select id="cardtocard_to_paya" name="cardtocard_to_paya"
                                            class="state_select cardtocard_to_paya cardtocard_to_paya_select cardtocard_field">
                                        <option value=""><?php _e( 'شماره شبا', 'wc_cardtocard' ) ?></option>
										<?php foreach ( $account_ibans as $val ) { ?>
                                            <option value="<?php echo $val ?>"><?php echo $val ?></option>
										<?php } ?>
                                    </select>
                                </p>

							<?php } ?>

							<?php if ( $this->cardtocard_from != 'no' ) { ?>
                                <p id="cardtocard_from_paya" class="form-row form-row-wide clear-both">
                                    <label for="cardtocard_from_paya"
                                           class="cardtocard_from_paya_label cardtocard_field cardtocard_label">
										<?php _e( 'شماره شبای شما', 'wc_cardtocard' ) ?>
										<?php if ( $this->cardtocard_from == 'required' ) { ?>
                                            <abbr class="required"
                                                  title="<?php _e( 'ضروری', 'wc_cardtocard' ) ?>">*</abbr>
										<?php } ?>
                                    </label>
                                    <input type="text" name="cardtocard_from_paya[]" id="cardtocard_from_paya"
                                           class="input-text cardtocard_from_paya cardtocard_from_paya_focus cardtocard_field"
                                           style="float:left;width:350px;text-align:center !important;margin:5px;"
                                           value="">

                                </p>
								<?php
							}
						} ?>

                        <!--واریز به کارت-->
						<?php if ( in_array( 'shetab', $method ) ) { ?>

							<?php if ( $this->cardtocard_to != 'no' ) { ?>
                                <p id="cardtocard_to_shetab_select" class="form-row form-row-wide clear-both">

                                    <label for="cardtocard_to_shetab"
                                           class="cardtocard_to_shetab_label cardtocard_field cardtocard_label">
										<?php _e( 'واریز شده به کارت', 'wc_cardtocard' ) ?>
										<?php if ( $this->cardtocard_to == 'required' ) { ?>
                                            <abbr class="required"
                                                  title="<?php _e( 'ضروری', 'wc_cardtocard' ) ?>">*</abbr>
										<?php } ?>
                                    </label>

                                    <select id="cardtocard_to_shetab" name="cardtocard_to_shetab"
                                            class="state_select cardtocard_to_shetab cardtocard_to_shetab_select cardtocard_field">
                                        <option value=""><?php _e( 'شماره کارت', 'wc_cardtocard' ) ?></option>
										<?php foreach ( $account_card_numbers as $val ) { ?>
                                            <option value="<?php echo $val ?>"><?php echo $val ?></option>
										<?php } ?>
                                    </select>
                                </p>
							<?php } ?>

							<?php if ( $this->cardtocard_from != 'no' ) { ?>
                                <!--شماره کارت-->
                                <p id="cardtocard_from_shetab" class="form-row form-row-wide clear-both">
									<?php
									switch ( $this->cardtocard_card ) {
										case '4' :
											$width = '350';
											$label = __( '4 رقم پایانی شماره کارت شما', 'wc_cardtocard' );
											break;

										case '8' :
											$width = '170';
											$label = __( '8 رقم پایانی شماره کارت شما', 'wc_cardtocard' );
											break;

										case '12' :
											$width = '110';
											$label = __( '12 رقم پایانی شماره کارت شما', 'wc_cardtocard' );
											break;

										case '8-4' :
											$width = '80';
											$label = __( 'شماره کارت 16 رقمی شما', 'wc_cardtocard' );
											break;

										default :
											$width = '80';
											$label = __( 'شماره کارت 16 رقمی شما', 'wc_cardtocard' );
											break;
									}
									?>

                                    <label for="cardtocard_from_shetab"
                                           class="cardtocard_from_shetab_label cardtocard_field cardtocard_label">
										<?php echo $label; ?>
										<?php if ( $this->cardtocard_from == 'required' ) { ?>
                                            <abbr class="required"
                                                  title="<?php _e( 'ضروری', 'wc_cardtocard' ) ?>">*</abbr>
										<?php } ?>
                                    </label>


									<?php ob_start(); ?>
                                    <input type="text" name="cardtocard_from_shetab[]" id="cardtocard_from_shetab"
                                           class="input-text cardtocard_from_shetab cardtocard_from_shetab_focus cardtocard_field"
                                           style="float:left;width:<?php echo $width; ?>px;text-align:center !important;margin:5px;"
                                           value="" maxlength="4">
									<?php $field = ob_get_clean();

									$card = $this->cardtocard_card;

									if ( in_array( $card, array( '8-4', '16', '12', '8', '4' ) ) ) {
										echo $field;
									}
									if ( in_array( $card, array( '8-4', '16', '12', '8' ) ) ) {
										echo $field;
									}
									if ( in_array( $card, array( '16', '12' ) ) ) {
										echo $field;
									} else if ( $card == '8-4' ) { ?>
                                        <input type="text" name="cardtocard_from_shetab[]" id="cardtocard_from_shetab"
                                               readonly="readonly" disabled="disabled"
                                               class="input-text cardtocard_from_shetab cardtocard_field"
                                               style="float:left;width:<?php echo $width; ?>px;text-align:center !important;margin:5px;"
                                               value="****" maxlength="4">
									<?php }
									if ( in_array( $card, array( '8-4', '16' ) ) ) {
										echo $field;
									} ?>
                                </p>
							<?php } ?>
						<?php } ?>


                        <!--بانک واریز کننده-->
						<?php if ( $this->cardtocard_bank != 'no' ) { ?>
                            <p id="cardtocard_bank" class="form-row form-row-wide clear-both">
                                <label for="cardtocard_bank_id"
                                       class="cardtocard_bank_id_label cardtocard_field cardtocard_label">
									<?php _e( 'بانک حساب شما', 'wc_cardtocard' ) ?>
									<?php if ( $this->cardtocard_bank == 'required' ) { ?>
                                        <abbr class="required" title="<?php _e( 'ضروری', 'wc_cardtocard' ) ?>">*</abbr>
									<?php } ?>
                                </label>

                                <input type="text" name="cardtocard_bank_id" id="cardtocard_bank_id"
                                       class="input-text cardtocard_bank_id cardtocard_field"
                                       style="float:left;width:350px;text-align:center !important;margin:5px;"
                                       value="" placeholder="">
                            </p>
						<?php } ?>

                        <!--شماره پیگیری-->
						<?php if ( $this->cardtocard_trans != 'no' ) { ?>
                            <p id="cardtocard_trans" class="form-row form-row-wide clear-both">
                                <label for="cardtocard_trans_id"
                                       class="cardtocard_trans_id_label cardtocard_field cardtocard_label">
									<?php _e( 'شناسه پیگیری', 'wc_cardtocard' ) ?>
									<?php if ( $this->cardtocard_trans == 'required' ) { ?>
                                        <abbr class="required" title="<?php _e( 'ضروری', 'wc_cardtocard' ) ?>">*</abbr>
									<?php } ?>
                                </label>

                                <input type="text" name="cardtocard_trans_id" id="cardtocard_trans_id"
                                       class="input-text cardtocard_trans_id cardtocard_field"
                                       style="float:left;width:350px;text-align:center !important;margin:5px;"
                                       value="" placeholder="">
                            </p>
						<?php } ?>

                        <!--مبلغ-->
						<?php if ( $this->cardtocard_price != 'no' ) { ?>
                            <p id="cardtocard_price" class="form-row form-row-wide clear-both">
                                <label for="cardtocard_price_amount"
                                       class="cardtocard_price_amount_label cardtocard_field cardtocard_label">
									<?php printf( __( 'مبلغ به %s', 'wc_cardtocard' ), $currency ) ?>
									<?php if ( $this->cardtocard_price == 'required' ) { ?>
                                        <abbr class="required" title="<?php _e( 'ضروری', 'wc_cardtocard' ) ?>">*</abbr>
									<?php } ?>
                                </label>

                                <input type="text" name="cardtocard_price_amount" id="cardtocard_price_amount"
                                       class="input-text cardtocard_price_amount cardtocard_field"
                                       style="float:left;width:350px;text-align:center !important;margin:5px;"
                                       value="<?php echo $price ?>" placeholder="<?php echo $price ?>">
                            </p>
						<?php } ?>

                        <!--تاریخ-->
						<?php if ( $this->cardtocard_date != 'no' ) { ?>
                            <div id="cardtocard_date" class="form-row form-row-wide clear-both">
                                <label for="cardtocard_day"
                                       class="cardtocard_date_label cardtocard_field cardtocard_label">
									<?php _e( 'تاریخ', 'wc_cardtocard' ) ?>
									<?php if ( $this->cardtocard_date == 'required' ) { ?>
                                        <abbr class="required" title="<?php _e( 'ضروری', 'wc_cardtocard' ) ?>">*</abbr>
									<?php } ?>
                                </label>

                                <input type="text" name="cardtocard_year" id="cardtocard_year"
                                       class="input-text cardtocard_year cardtocard_field"
                                       style="float:left;width:110px;text-align:center !important;margin:5px;"
                                       maxlength="4" value="" placeholder="<?php _e( 'سال', 'wc_cardtocard' ) ?>">

                                <div class="cardtocard_month_wrap"
                                     style="display:inline-table;width:110px;margin:5px;float: left;">
                                    <select id="cardtocard_month" name="cardtocard_month"
                                            class="state_select cardtocard_month cardtocard_date_select cardtocard_field"
                                            title="">
                                        <option value=""><?php _e( 'ماه', 'wc_cardtocard' ) ?></option>
										<?php foreach ( $months as $key => $val ) { ?>
                                            <option value="<?php echo $val ?>"><?php echo $val ?></option>
										<?php } ?>
                                    </select>
                                </div>


                                <div class="cardtocard_day_wrap"
                                     style="display:inline-table;width:110px;margin:5px;float: left;">
                                    <select id="cardtocard_day" name="cardtocard_day"
                                            class="state_select cardtocard_day cardtocard_date_select cardtocard_field">
                                        <option value=""><?php _e( 'روز', 'wc_cardtocard' ) ?></option>
										<?php for ( $x = 0; $x <= 31; $x ++ ) { ?>
                                            <option value="<?php echo $x ?>"><?php echo $x ?></option>
										<?php } ?>
                                    </select>
                                </div>
                            </div>
						<?php } ?>


                        <!--ساعت-->
						<?php if ( $this->cardtocard_time != 'no' ) { ?>
                            <div id="cardtocard_time" class="form-row form-row-wide clear-both">
                                <label for="cardtocard_am_pm"
                                       class="cardtocard_time_label cardtocard_field cardtocard_label">
									<?php _e( 'ساعت', 'wc_cardtocard' ) ?>
									<?php if ( $this->cardtocard_time == 'required' ) { ?>
                                        <abbr class="required" title="<?php _e( 'ضروری', 'wc_cardtocard' ) ?>">*</abbr>
									<?php } ?>
                                </label>

                                <input type="text" name="cardtocard_hour" id="cardtocard_hour"
                                       class="input-text cardtocard_hour cardtocard_time cardtocard_field" maxlength="2"
                                       style="float:left;width:110px;text-align:center !important;margin:5px;"
                                       value="" placeholder="<?php _e( 'ساعت', 'wc_cardtocard' ) ?>">

                                <input type="text" name="cardtocard_min" id="cardtocard_min"
                                       class="input-text cardtocard_min cardtocard_time cardtocard_field" maxlength="2"
                                       style="float:left;width:110px;text-align:center !important;margin:5px;"
                                       value="" placeholder="<?php _e( 'دقیقه', 'wc_cardtocard' ) ?>">

                                <div class="cardtocard_am_pm_wrap"
                                     style="display:inline-table;width:110px;margin:5px;float: left;">
                                    <select id="cardtocard_am_pm" name="cardtocard_am_pm"
                                            class="state_select cardtocard_am_pm cardtocard_date_select cardtocard_field">
                                        <option value=""><?php _e( 'ساعت', 'wc_cardtocard' ) ?></option>
                                        <option value="AM"><?php _e( 'قبل از ظهر', 'wc_cardtocard' ) ?></option>
                                        <option value="PM"><?php _e( 'بعد از ظهر', 'wc_cardtocard' ) ?></option>
                                    </select>
                                </div>
                            </div>
						<?php } ?>


                        <!--توضیحات اضافی-->
						<?php if ( $this->cardtocard_note != 'no' ) { ?>
                            <p id="cardtocard_note" class="form-row form-row-wide clear-both">
                                <label for="cardtocard_note_text"
                                       class="cardtocard_note_text_label cardtocard_field cardtocard_label">
									<?php _e( 'توضیحات', 'wc_cardtocard' ) ?>
									<?php if ( $this->cardtocard_note == 'required' ) { ?>
                                        <abbr class="required" title="<?php _e( 'ضروری', 'wc_cardtocard' ) ?>">*</abbr>
									<?php } ?>
                                </label>

                                <textarea name="cardtocard_note_text" id="cardtocard_note_text"
                                          class="input-text cardtocard_note_text cardtocard_field"
                                          style="float:left;width:350px;margin:5px;"
                                          placeholder="<?php _e( 'توضیحات اضافی', 'wc_cardtocard' ) ?>"></textarea>
                            </p>
						<?php } ?>

                        <br/>
                        <p class="form-row form-row-wide clear-both">
                            <input type="submit" name="cardtocard_submit" class="btn wc-forward button alt"
                                   id="cardtocard_payment_button" value="<?php _e( 'ثبت', 'wc_cardtocard' ) ?>"/>
                            <a class="cancel btn wc-forward button"
                               href="<?php echo function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : $woocommerce->cart->get_checkout_url() ?>"><?php _e( 'بازگشت', 'wc_cardtocard' ) ?></a>
                        </p>
                    </form>

					<?php
					echo ! empty( $this->message_part_three ) ? self::replace( $this->message_part_three, $order_id ) : '';
					?>

                </div>

                <style type="text/css">
                    .cardtocard-table * {
                        text-align: center;
                    }

                    .cardtocard-table {
                        width: 100%
                    }

                    .cardtocard_field {
                        margin: 5px;
                        float: left;
                    }

                    .cardtocard_label {
                        float: right;
                        width: 100%;
                        max-width: 186px;
                    }

                    .cardtocard_type_label {
                        float: right;
                    }

                    .cardtocard_type_label {
                        display: inline;
                        margin: 5px;
                    }

                    .cardtocard_type_container {
                        float: left;
                        text-align: center;
                    }

                    .cardtocard_date_select {
                        width: 110px !important;
                    }

                    .cardtocard_to_shetab_select, .cardtocard_to_hesab_select, .cardtocard_to_paya_select {
                        width: 350px !important;
                    }

                    .clear-both {
                        clear: both;
                    }
                </style>

                <script type="text/javascript">
                    jQuery(".cardtocard_from_shetab_focus").on('input', function () {
                        if (jQuery(this).val().length === parseInt(jQuery(this).attr('maxlength'))) {
                            jQuery(this).next(".cardtocard_from_shetab_focus").focus();
                        }
                    });
                    jQuery(".cardtocard_time").on('input', function () {
                        if (jQuery(this).val().length === parseInt(jQuery(this).attr('maxlength'))) {
                            jQuery(this).next(".cardtocard_time").focus();
                        }
                    });
					<?php if ( count( $method ) > 1 ) { ?>
                    function show_hide_cardtocart() {
                        if (jQuery('input[name="cardtocard_type"]<?php echo $checked ?>').val() === 'hesab') {
                            jQuery("#cardtocard_from_shetab").hide("slow");
                            jQuery("#cardtocard_from_hesab").show("slow");
                            jQuery("#cardtocard_from_paya").hide("slow");

                            jQuery("#cardtocard_to_shetab_select").hide("slow");
                            jQuery("#cardtocard_to_hesab_select").show("slow");
                            jQuery("#cardtocard_to_paya_select").hide("slow");
                        }
                        else if (jQuery('input[name="cardtocard_type"]<?php echo $checked ?>').val() === 'paya') {
                            jQuery("#cardtocard_from_shetab").hide("slow");
                            jQuery("#cardtocard_from_hesab").hide("slow");
                            jQuery("#cardtocard_from_paya").show("slow");

                            jQuery("#cardtocard_to_shetab_select").hide("slow");
                            jQuery("#cardtocard_to_hesab_select").hide("slow");
                            jQuery("#cardtocard_to_paya_select").show("slow");
                        }
                        else {
                            jQuery("#cardtocard_from_shetab").show("slow");
                            jQuery("#cardtocard_from_hesab").hide("slow");
                            jQuery("#cardtocard_from_paya").hide("slow");

                            jQuery("#cardtocard_to_shetab_select").show("slow");
                            jQuery("#cardtocard_to_hesab_select").hide("slow");
                            jQuery("#cardtocard_to_paya_select").hide("slow");
                        }
                    }

                    jQuery(document).ready(function (jQuery) {
                        show_hide_cardtocart();
                        jQuery('input[name="cardtocard_type"]').on("click", function () {
                            show_hide_cardtocart();
                        });
                    });
					<?php } ?>
                    jQuery(document).on("click", "#cardtocard_payment_button", function () {
                        jQuery('.cardtocard-checkout-form').block({
                            message: null,
                            overlayCSS: {
                                background: '#fff',
                                opacity: 0.6
                            }
                        });
                        var cardtocard_from = document.getElementsByClassName('cardtocard_from_' + jQuery('input[name="cardtocard_type"]<?php echo $checked ?>').val()),
                            cardtocard_from = [].map.call(cardtocard_from, function (input) {
                                return input.value;
                            }).join('-');

                        jQuery.ajax({
                            url: "<?php echo admin_url( 'admin-ajax.php' ) ?>",
                            type: "POST",
                            data: {
                                action: "cardtocard_submit_result",
                                security: '<?php echo wp_create_nonce( "cardtocard-submit-result" ); ?>',
                                cardtocard_type: jQuery('input[name="cardtocard_type"]<?php echo $checked ?>').val(),
                                cardtocard_to: jQuery('select[name="cardtocard_to_' + jQuery('input[name="cardtocard_type"]<?php echo $checked ?>').val() + '"]').val(),
                                cardtocard_from: cardtocard_from,
                                cardtocard_bank_id: jQuery('input[name="cardtocard_bank_id"]').val(),
                                cardtocard_trans_id: jQuery('input[name="cardtocard_trans_id"]').val(),
                                cardtocard_price_amount: jQuery('input[name="cardtocard_price_amount"]').val(),
                                cardtocard_note_text: jQuery('textarea[name="cardtocard_note_text"]').val(),
                                cardtocard_date: jQuery('select[name="cardtocard_day"]').val() + "-" + jQuery('select[name="cardtocard_month"]').val() + "-" + jQuery('input[name="cardtocard_year"]').val(),
                                cardtocard_time: jQuery('input[name="cardtocard_hour"]').val() + ":" + jQuery('input[name="cardtocard_min"]').val() + ":" + jQuery('select[name="cardtocard_am_pm"]').val(),
                                order_id: <?php echo $order_id ?>
                            },
                            success: function (response) {
                                if (response.result && response.result === 'success') {
                                    window.location.href = response.redirect;
                                    return false;
                                }
                                else {
                                    var target = jQuery('#cardtocard_payment_button').closest('form');
                                    jQuery('.woocommerce-error, .woocommerce-message').remove();
                                    target.before(response);
                                    jQuery('html, body').animate({
                                        scrollTop: jQuery("#cardtocard-anchor").offset().top - 60
                                    }, 2000);
                                }
                            },
                            complete: function () {
                                jQuery('.cardtocard-checkout-form').unblock();
                            }
                        });
                        return false;
                    });
                </script>
				<?php
			}

			public static function cardtocard_submit_result() {

				check_ajax_referer( 'cardtocard-submit-result', 'security' );

				$cardtocard_type         = isset( $_POST['cardtocard_type'] ) ? wc_clean( $_POST['cardtocard_type'] ) : '';
				$cardtocard_to           = isset( $_POST['cardtocard_to'] ) ? wc_clean( $_POST['cardtocard_to'] ) : '';
				$cardtocard_from         = isset( $_POST['cardtocard_from'] ) ? wc_clean( $_POST['cardtocard_from'] ) : '';
				$cardtocard_bank_id      = isset( $_POST['cardtocard_bank_id'] ) ? wc_clean( $_POST['cardtocard_bank_id'] ) : '';
				$cardtocard_trans_id     = isset( $_POST['cardtocard_trans_id'] ) ? wc_clean( $_POST['cardtocard_trans_id'] ) : '';
				$cardtocard_price_amount = isset( $_POST['cardtocard_price_amount'] ) ? wc_clean( $_POST['cardtocard_price_amount'] ) : '';
				$cardtocard_note_text    = isset( $_POST['cardtocard_note_text'] ) ? wc_clean( $_POST['cardtocard_note_text'] ) : '';
				$cardtocard_date         = isset( $_POST['cardtocard_date'] ) ? wc_clean( $_POST['cardtocard_date'] ) : '';
				$cardtocard_time         = isset( $_POST['cardtocard_time'] ) ? wc_clean( $_POST['cardtocard_time'] ) : '';
				$order_id                = isset( $_POST['order_id'] ) ? intval( $_POST['order_id'] ) : '';

				$cardtocard = self::cardtocard_option();

				if ( empty( $cardtocard_type ) || ! in_array( $cardtocard_type, array( 'shetab', 'hesab', 'paya' ) ) ) {
					$method = $cardtocard->payment_methods;
					if ( count( $method ) == 1 ) {
						$cardtocard_type = $method[0];
					}
				}

				$message = '';

				if ( empty( $cardtocard_bank_id ) && $cardtocard->cardtocard_bank == 'required' ) {
					$message .= __( 'پر کردن فیلد "بانک حساب شما" الزامیست .', 'wc_cardtocard' ) . '<br>';
				}

				if ( empty( $cardtocard_trans_id ) && $cardtocard->cardtocard_trans == 'required' ) {
					$message .= __( 'پر کردن فیلد "شناسه پیگیری" الزامیست .', 'wc_cardtocard' ) . '<br>';
				}

				if ( empty( $cardtocard_price_amount ) && $cardtocard->cardtocard_price == 'required' ) {
					$message .= __( 'پر کردن فیلد "مبلغ واریز" الزامیست .', 'wc_cardtocard' ) . '<br>';
				}

				if ( empty( $cardtocard_note_text ) && $cardtocard->cardtocard_note == 'required' ) {
					$message .= __( 'پر کردن فیلد "توضیحات" الزامیست .', 'wc_cardtocard' ) . '<br>';
				}

				$cardtocard_date_count = explode( '-', $cardtocard_date );
				$cardtocard_date_count = array_filter( $cardtocard_date_count );
				if ( count( $cardtocard_date_count ) != 3 && $cardtocard->cardtocard_date == 'required' ) {
					$message .= __( 'پر کردن فیلد "تاریخ" الزامیست .', 'wc_cardtocard' ) . '<br>';
				}

				$cardtocard_time_count = explode( ':', $cardtocard_time );
				$cardtocard_time_count = array_filter( $cardtocard_time_count );
				if ( count( $cardtocard_time_count ) != 3 && $cardtocard->cardtocard_time == 'required' ) {
					$message .= __( 'پر کردن فیلد "ساعت" الزامیست .', 'wc_cardtocard' ) . '<br>';
				}

				if ( $cardtocard_type == 'shetab' ) {

					if ( empty( $cardtocard_to ) && $cardtocard->cardtocard_to == 'required' ) {
						$message .= __( 'پر کردن فیلد "واریز شده به کارت" الزامیست .', 'wc_cardtocard' ) . '<br>';
					}

					$cardtocard_from         = explode( '-', $cardtocard_from );
					$cardtocard_from         = array_filter( $cardtocard_from );
					$cardtocard_from         = implode( '-', $cardtocard_from );
					$cardtocard_from_counter = strlen( str_ireplace( '-', '', $cardtocard_from ) );

					switch ( $cardtocard->cardtocard_card ) {
						case '4' :
							$cardtocard_from_number = 4;
							break;

						case '8' :
							$cardtocard_from_number = 8;
							break;

						case '12' :
							$cardtocard_from_number = 12;
							break;

						default :
							$cardtocard_from_number = 16;
							break;
					}

					if ( $cardtocard_from_counter != $cardtocard_from_number && $cardtocard->cardtocard_from == 'required' ) {
						$message .= __( 'پر کردن فیلد "شماره کارت شما" الزامیست .', 'wc_cardtocard' ) . '<br>';
					}

				} else if ( $cardtocard_type == 'hesab' ) {

					if ( empty( $cardtocard_to ) && $cardtocard->cardtocard_to == 'required' ) {
						$message .= __( 'پر کردن فیلد "واریز شده به حساب" الزامیست .', 'wc_cardtocard' ) . '<br>';
					}


					if ( empty( $cardtocard_from ) && $cardtocard->cardtocard_from == 'required' ) {
						$message .= __( 'پر کردن فیلد "شماره حساب شما" الزامیست .', 'wc_cardtocard' ) . '<br>';
					}


				} else if ( $cardtocard_type == 'paya' ) {

					if ( empty( $cardtocard_to ) && $cardtocard->cardtocard_to == 'required' ) {
						$message .= __( 'پر کردن فیلد "واریز شده به شبا" الزامیست .', 'wc_cardtocard' ) . '<br>';
					}

					if ( empty( $cardtocard_from ) && $cardtocard->cardtocard_from == 'required' ) {
						$message .= __( 'پر کردن فیلد "شماره شبای شما" الزامیست .', 'wc_cardtocard' ) . '<br>';
					}


				} else {
					$message .= __( 'روش پرداخت معتبر نیست', 'wc_cardtocard' );
				}

				if ( empty( $order_id ) ) {
					$message .= __( 'اشکال در دریافت شماره سفارش رخ داده است', 'wc_cardtocard' );
				}

				if ( ! empty( $message ) && strlen( $message ) > 4 ) {
					wc_add_notice( $message, 'error' );
					wc_print_notices();
					die();
				} else {

					$order = new WC_Order( $order_id );

					if ( ! $order->needs_payment() ) {
						wc_add_notice( sprintf( __( 'This order&rsquo;s status is &ldquo;%s&rdquo;&mdash;it cannot be paid for. Please contact us if you need assistance.', 'woocommerce' ), wc_get_order_status_name( $order->get_status() ) ), 'error' );
						wc_print_notices();
						die();
					}

					if ( self::payment_method( $order ) != CARDTOCARD_ID ) {
						wc_add_notice( __( 'روش پرداخت این سفارش به صورت کارت به کارت نمی باشد', 'wc_cardtocard' ), 'error' );
						wc_print_notices();
						die();
					}

					$order->update_status( 'on-hold', __( 'پرداخت از طریق کارت به کارت', 'wc_cardtocard' ) );

					if ( function_exists( 'wc_reduce_stock_levels' ) ) {
						wc_reduce_stock_levels( $order_id );
					} else {
						$order->reduce_order_stock();
					}

					WC()->cart->empty_cart();

					$metas = array(
						'cardtocard_type',
						'cardtocard_to',
						'cardtocard_from',
						'cardtocard_bank_id',
						'cardtocard_trans_id',
						'cardtocard_price_amount',
						'cardtocard_note_text',
						'cardtocard_date',
						'cardtocard_time'
					);
					foreach ( $metas as $meta ) {
						if ( ! empty( ${$meta} ) && stripos( $meta, 'undefined' ) === false ) {
							update_post_meta( $order_id, '_' . $meta, ${$meta} );
						}
					}

					if ( ! empty( $cardtocard->message_submit ) ) {
						wc_add_notice( self::replace( $cardtocard->message_submit, $order_id ), 'success' );
					}

					wp_send_json( array(
						'result'   => 'success',
						'redirect' => add_query_arg( 'wc_status', 'success', self::get_return_url_( $order ) ),
					) );
					die();
				}
			}

			public static function replace( $text, $order_id = '' ) {

				$pageURL = ( is_ssl() || get_option( 'woocommerce_force_ssl_checkout' ) == 'yes' ) ? 'https://' : 'http://';

				if ( $_SERVER['SERVER_PORT'] != '80' ) {
					$pageURL .= $_SERVER['SERVER_NAME'] . ':' . $_SERVER['SERVER_PORT'] . $_SERVER['REQUEST_URI'];
				} else {
					$pageURL .= $_SERVER['SERVER_NAME'] . $_SERVER['REQUEST_URI'];
				}

				$pageURL = str_replace( '#038;', '&', $pageURL );

				$text = str_replace( array( '{link}', '{order_id}' ), array( $pageURL, $order_id ), $text );

				return wpautop( wptexturize( $text ) );
			}

			public static function get_return_url_( $order = null ) {
				if ( $order ) {
					$return_url = $order->get_checkout_order_received_url();
				} else {
					$return_url = wc_get_endpoint_url( 'order-received', '', wc_get_page_permalink( 'checkout' ) );
				}

				if ( is_ssl() || get_option( 'woocommerce_force_ssl_checkout' ) == 'yes' ) {
					$return_url = str_replace( 'http:', 'https:', $return_url );
				}

				return apply_filters( 'woocommerce_get_return_url', $return_url, $order );
			}

			public static function payment_method( $order ) {
				return method_exists( $order, 'get_payment_method' ) ? $order->get_payment_method() : $order->payment_method;
			}

			public function order_details( $order ) {

				$order_id = method_exists( $order, 'get_id' ) ? $order->get_id() : $order->id;
				$type     = get_post_meta( $order_id, '_cardtocard_type', true );

				if ( ! empty( $type ) ) {
					?>
                    <hr>
                    <p>
                        <strong><?php _e( 'روش پرداخت :', 'wc_cardtocard' ) ?></strong>
						<?php
						if ( $type == 'shetab' ) {
							_e( 'کارت به کارت', 'wc_cardtocard' );
							$label_to   = __( 'واریز شده به کارت :', 'wc_cardtocard' );
							$label_from = __( 'شماره کارت واریز کننده :', 'wc_cardtocard' );
						} else if ( $type == 'paya' ) {
							_e( 'پایا', 'wc_cardtocard' );
							$label_to   = __( 'واریز شده به شبای :', 'wc_cardtocard' );
							$label_from = __( 'شماره شبای واریز کننده :', 'wc_cardtocard' );
						} else if ( $type == 'hesab' ) {
							_e( 'واریز به حساب', 'wc_cardtocard' );
							$label_to   = __( 'واریز شده به حساب :', 'wc_cardtocard' );
							$label_from = __( 'شماره حساب واریز کننده :', 'wc_cardtocard' );
						} else {
							$label_to   = '';
							$label_from = '';
						}
						?>
                    </p>

					<?php if ( $_cardtocard_to = get_post_meta( $order_id, '_cardtocard_to', true ) ) : ?>
                        <p>
                            <strong><?php echo $label_to ?></strong>
							<?php
							echo $_cardtocard_to;
							?>
                        </p>
					<?php endif; ?>


					<?php if ( $_cardtocard_from = get_post_meta( $order_id, '_cardtocard_from', true ) ) : ?>
                        <p>
                            <strong><?php echo $label_from ?></strong>
                            <span style="color:#fff">PAN:</span>
							<?php
							echo $_cardtocard_from;
							?>

                        </p>
					<?php endif; ?>


					<?php if ( $_cardtocard_bank_id = get_post_meta( $order_id, '_cardtocard_bank_id', true ) ) : ?>
                        <p>
                            <strong><?php _e( 'بانک واریز کننده :', 'wc_cardtocard' ) ?></strong>
							<?php
							echo $_cardtocard_bank_id;
							?>
                        </p>
					<?php endif; ?>


					<?php if ( $_cardtocard_trans_id = get_post_meta( $order_id, '_cardtocard_trans_id', true ) ) : ?>
                        <p>
                            <strong><?php _e( 'شناسه پیگیری واریز :', 'wc_cardtocard' ) ?></strong>

							<?php
							echo $_cardtocard_trans_id;
							?>

                        </p>
					<?php endif; ?>


					<?php if ( $_cardtocard_price_amount = get_post_meta( $order_id, '_cardtocard_price_amount', true ) ) : ?>
                        <p>
                            <strong><?php _e( 'مبلغ واریز :', 'wc_cardtocard' ) ?></strong>
							<?php

							$currency = method_exists( $order, 'get_currency' ) ? $order->get_currency() : $order->get_order_currency();
							$currency = get_woocommerce_currency_symbol( $currency );

							echo $_cardtocard_price_amount . trim( sprintf( get_woocommerce_price_format(), $currency, '' ) );
							?>
                        </p>
					<?php endif; ?>


					<?php if ( $_cardtocard_note_text = get_post_meta( $order_id, '_cardtocard_note_text', true ) ) : ?>
                        <p>
                            <strong><?php _e( 'توضیحات واریز :', 'wc_cardtocard' ) ?></strong>
							<?php
							echo $_cardtocard_note_text;
							?>
                        </p>
					<?php endif; ?>

					<?php
					$time = str_ireplace( '-', ' ', get_post_meta( $order_id, '_cardtocard_date', true ) ) . ' ساعت ' . str_ireplace( array(
							':AM',
							':PM'
						), array(
							' قبل از ظهر',
							' بعد از ظهر'
						), get_post_meta( $order_id, '_cardtocard_time', true ) );
					if ( strlen( $time ) > 10 && stripos( $time, 'undefined' ) === false ) :
						?>
                        <p>
                            <strong><?php _e( 'زمان واریز :', 'wc_cardtocard' ) ?></strong>
							<?php
							echo $time;
							?>
                        </p>
					<?php endif;
				}
			}

			public static function cardtocard_activation() {

				wp_clear_scheduled_hook( 'woocommerce_cancel_unpaid_orders_cardtocard' );
				$held_duration = isset( $_POST['woocommerce_cardtocard_hold_stock_minutes'] ) ? $_POST['woocommerce_cardtocard_hold_stock_minutes'] : self::cardtocard_option( 'hold_stock_minutes', '60' );

				if ( $held_duration != '' ) {
					wp_schedule_single_event( time() + ( absint( $held_duration ) * 60 ), 'woocommerce_cancel_unpaid_orders_cardtocard' );
				}
			}

			public static function cardtocard_deactivation() {
				wp_clear_scheduled_hook( 'woocommerce_cancel_unpaid_orders_cardtocard' );
			}

			public static function woocommerce_cancel_unpaid_order( $cancel, $order ) {
				if ( self::cardtocard_option( 'enabled' ) == 'yes' && self::payment_method( $order ) == CARDTOCARD_ID ) {
					$cancel = false;
				}

				return $cancel;
			}

			public static function wc_cancel_unpaid_orders() {

				if ( self::cardtocard_option( 'enabled' ) != 'yes' ) {
					self::cardtocard_deactivation();

					return;
				}

				$held_duration = self::cardtocard_option( 'hold_stock_minutes' );

				if ( empty( $held_duration ) || $held_duration < 1 || get_option( 'woocommerce_manage_stock' ) != 'yes' ) {
					self::cardtocard_deactivation();

					return;
				}

				global $wpdb;

				$date = date( "Y-m-d H:i:s", strtotime( '-' . absint( $held_duration ) . ' MINUTES', current_time( 'timestamp' ) ) );

				$unpaid_orders = $wpdb->get_col( $wpdb->prepare( "
					SELECT posts.ID
					FROM {$wpdb->posts} AS posts
					WHERE 	posts.post_type   IN ('" . implode( "','", wc_get_order_types() ) . "')
					AND 	posts.post_status = 'wc-pending'
					AND 	posts.post_modified < %s
				", $date ) );

				if ( $unpaid_orders ) {
					foreach ( $unpaid_orders as $unpaid_order ) {
						$order = wc_get_order( $unpaid_order );

						if ( self::payment_method( $order ) == CARDTOCARD_ID ) {
							if ( apply_filters( 'woocommerce_cancel_unpaid_order_cardtocard', 'checkout' === get_post_meta( $unpaid_order, '_created_via', true ), $order ) ) {
								$order->update_status( 'cancelled', __( 'Unpaid order cancelled - time limit reached.', 'woocommerce' ) );
							}
						}
					}
				}

				self::cardtocard_deactivation();
				wp_schedule_single_event( time() + ( absint( $held_duration ) * 60 ), 'woocommerce_cancel_unpaid_orders_cardtocard' );
			}
		}

		register_activation_hook( __FILE__, array( 'WC_Gateway_CardtoCard', 'cardtocard_activation' ) );
		register_deactivation_hook( __FILE__, array( 'WC_Gateway_CardtoCard', 'cardtocard_deactivation' ) );

		add_filter( 'woocommerce_cancel_unpaid_order', array(
			'WC_Gateway_CardtoCard',
			'woocommerce_cancel_unpaid_order'
		), 10, 2 );
		add_action( 'woocommerce_cancel_unpaid_orders_cardtocard', array(
			'WC_Gateway_CardtoCard',
			'wc_cancel_unpaid_orders'
		) );

		add_action( 'wp_ajax_nopriv_cardtocard_submit_result', array(
			'WC_Gateway_CardtoCard',
			'cardtocard_submit_result'
		) );
		add_action( 'wp_ajax_cardtocard_submit_result', array( 'WC_Gateway_CardtoCard', 'cardtocard_submit_result' ) );
	}
}

add_action( 'plugins_loaded', 'Load_CardtoCard_Gateway' );