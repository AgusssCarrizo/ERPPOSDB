import Alpine from 'alpinejs';

const currency = new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS' });

const isEmpty = (value) => value === '' || value === null || Number.isNaN(value);
const round2 = (value) => Math.round(value * 100) / 100;

/**
 * Formulario de producto: costo, margen y precio se calculan entre sí,
 * IVA sugerido o manual, y vista previa de la imagen.
 * Se usa en resources/views/erp/products/_form.blade.php
 *
 *  - Cambiar el margen  -> recalcula el precio.
 *  - Cambiar el precio  -> recalcula el margen.
 *  - Cambiar el costo   -> mantiene el margen y recalcula el precio.
 */
Alpine.data('productForm', ({ cost, price, tax, taxPresets, image }) => ({
    cost,
    price,
    tax,
    margin: null,
    taxOption: '',
    preview: image,
    removeImage: false,

    init() {
        this.margin = this.marginFor(this.price);
        this.taxOption = taxPresets.includes(this.tax) ? String(this.tax) : 'custom';
    },

    // Margen sobre el costo: costo 1000 y precio 1500 = 50%.
    marginFor(price) {
        if (!(this.cost > 0) || isEmpty(price)) return null;

        return round2(((price - this.cost) / this.cost) * 100);
    },

    onCostInput() {
        if (isEmpty(this.margin)) {
            this.onPriceInput();
        } else {
            this.onMarginInput();
        }
    },

    onMarginInput() {
        if (isEmpty(this.margin) || isEmpty(this.cost)) return;

        this.price = round2(this.cost * (1 + this.margin / 100));
    },

    onPriceInput() {
        this.margin = this.marginFor(this.price);
    },

    onTaxOptionChange() {
        if (this.taxOption === 'custom') {
            this.$nextTick(() => this.$refs.customTax.focus());
        } else {
            this.tax = Number(this.taxOption);
        }
    },

    get profit() {
        return (this.price || 0) - (this.cost || 0);
    },

    get taxAmount() {
        return ((this.price || 0) * (this.tax || 0)) / 100;
    },

    get finalPrice() {
        return (this.price || 0) + this.taxAmount;
    },

    money(value) {
        return currency.format(value || 0);
    },

    pickImage(event) {
        const [file] = event.target.files;
        if (!file) return;

        this.preview = URL.createObjectURL(file);
        this.removeImage = false;
    },

    clearImage() {
        this.$refs.image.value = '';
        this.preview = null;
        this.removeImage = true;
    },
}));

/**
 * Selector de imagen con vista previa (foto de portada de categorías).
 */
Alpine.data('imagePicker', (image) => ({
    preview: image,

    pick(event) {
        const [file] = event.target.files;
        if (file) this.preview = URL.createObjectURL(file);
    },
}));

/**
 * Armado del catálogo PDF: resumen en vivo de categorías, productos y páginas.
 * Se usa en resources/views/erp/catalog/index.blade.php
 */
Alpine.data('catalogBuilder', (categories, selected, perPage) => ({
    categories, // [{ id, count }] con count = productos con stock
    selected, // ids marcados (como texto, por x-model)

    get chosen() {
        return this.categories.filter((category) => this.selected.includes(String(category.id)));
    },

    get productCount() {
        return this.chosen.reduce((total, category) => total + category.count, 0);
    },

    // Portada + por cada categoría: su página de foto y las de productos.
    get pageCount() {
        if (this.productCount === 0) return 0;

        return 1 + this.chosen.reduce((total, category) => total + 1 + Math.ceil(category.count / perPage), 0);
    },

    selectAll() {
        this.selected = this.categories.filter((category) => category.count > 0).map((category) => String(category.id));
    },

    selectNone() {
        this.selected = [];
    },
}));

/**
 * Ajuste de stock: muestra cómo queda el stock antes de guardar y filtra los motivos según el modo.
 * Se usa en resources/views/erp/inventory/adjust.blade.php
 */
Alpine.data('stockAdjust', ({ products, reasons, productId, colorId, mode, quantity, reason }) => ({
    products, // { id: { stock, unassigned, url, colors: [{ id, name, stock }] } }
    reasons, // [{ value, label, direction: 'in' | 'out' | 'both' }]
    productId,
    colorId, // si el producto tiene colores, se ajusta uno
    mode, // 'add' | 'remove' | 'count'
    quantity,
    reason,

    get product() {
        return this.products[this.productId] ?? null;
    },

    get current() {
        const color = this.product?.colors.find((item) => item.id === Number(this.colorId));

        return color?.stock ?? this.product?.stock ?? 0;
    },

    get difference() {
        if (this.quantity === '' || this.quantity === null) return null;
        if (this.mode === 'count') return this.quantity - this.current;

        return this.mode === 'add' ? this.quantity : -this.quantity;
    },

    get after() {
        return this.difference === null ? null : this.current + this.difference;
    },

    get availableReasons() {
        const direction = this.mode === 'add' ? 'in' : 'out';

        return this.reasons.filter((option) => [direction, 'both'].includes(option.direction));
    },

    init() {
        this.$watch('productId', () => (this.colorId = ''));

        // Si el motivo elegido no corresponde al modo nuevo, se limpia.
        this.$watch('mode', () => {
            if (!this.availableReasons.some((option) => option.value === this.reason)) this.reason = '';
        });
    },
}));

/**
 * Carga de una compra: líneas de productos, totales y cuánto queda debiendo.
 * Se usa en resources/views/erp/purchases/create.blade.php
 */
let purchaseItemKey = 0;

Alpine.data('purchaseForm', ({ products, items, taxAmount, paidNow, paymentMethod, errors }) => ({
    products, // { id: { cost, stock, colors: [{ id, name }] } }
    items: items.map((item) => ({ color_id: '', ...item, key: purchaseItemKey++ })),
    taxAmount,
    paidNow,
    paymentMethod,
    errors, // errores de validación de Laravel, ej. { 'items.0.product_id': ['…'] }

    addItem() {
        this.items.push({ product_id: '', color_id: '', quantity: 1, unit_cost: '', key: purchaseItemKey++ });
    },

    removeItem(index) {
        this.items.splice(index, 1);
    },

    // Al elegir un producto, propone su último costo.
    pickProduct(item) {
        const product = this.products[item.product_id];
        item.color_id = '';
        if (product) item.unit_cost = product.cost;
    },

    costChanged(item) {
        const product = this.products[item.product_id];

        return product && item.unit_cost !== '' && Number(item.unit_cost) !== product.cost;
    },

    subtotal(item) {
        return (Number(item.quantity) || 0) * (Number(item.unit_cost) || 0);
    },

    get itemsTotal() {
        return this.items.reduce((total, item) => total + this.subtotal(item), 0);
    },

    get total() {
        return Math.round((this.itemsTotal + (Number(this.taxAmount) || 0)) * 100) / 100;
    },

    get debt() {
        return Math.max(0, this.total - (Number(this.paidNow) || 0));
    },

    money(value) {
        return currency.format(value || 0);
    },
}));

/**
 * Repartir ganancias: primero las deudas (en orden), el resto en partes iguales.
 * Se usa en resources/views/erp/debts/distribute.blade.php. El servidor vuelve a hacer la cuenta.
 *
 * `payments` se completa solo al cambiar el importe, hasta que se toca alguno a mano.
 */
Alpine.data('distributionForm', ({ amount, debts, payments, partners }) => ({
    amount,
    debts, // [{ id, balance }]
    payments: payments ?? {},
    manual: payments !== null,

    init() {
        this.$watch('amount', () => this.fill());
        this.fill();
    },

    fill(force = false) {
        if (force) this.manual = false;
        if (this.manual) return;

        let left = this.cents(this.amount);
        this.payments = Object.fromEntries(this.debts.map((debt) => {
            const paid = Math.min(left, this.cents(debt.balance));
            left -= paid;

            return [debt.id, paid ? paid / 100 : ''];
        }));
    },

    // Centavos enteros, como en ProfitSharing.
    cents(value) {
        return Math.round((Number(value) || 0) * 100);
    },

    get rest() {
        return this.cents(this.amount) - Object.values(this.payments).reduce((total, paid) => total + this.cents(paid), 0);
    },

    share(index) {
        const rest = Math.max(0, this.rest);

        return (Math.floor(rest / partners) + (index < rest % partners ? 1 : 0)) / 100;
    },

    money(value) {
        return currency.format(value || 0);
    },
}));

/**
 * Fila del listado de productos: doble click en Margen o IVA para editarlos.
 * Enter o click afuera guarda, Escape cancela. Se usa en resources/views/erp/products/index.blade.php
 *
 * `pricing` viene de Product::pricingSummary() y se reemplaza con la respuesta del servidor.
 */
Alpine.data('productRow', (url, pricing) => ({
    pricing,
    editing: null, // 'margin' | 'tax_rate' | null
    draft: '',
    saving: false,
    error: null,
    saved: false,

    edit(field) {
        if (this.editing === field) return; // doble click dentro del input: no reiniciar
        if (field === 'margin' && !this.pricing.has_cost) return;

        this.editing = field;
        this.draft = this.pricing[field] ?? '';
        this.error = null;

        this.$nextTick(() => {
            this.$refs[field].focus();
            this.$refs[field].select();
        });
    },

    // En pantallas táctiles no hay doble click: alcanza con un toque.
    tap(field) {
        if (window.matchMedia('(hover: none)').matches) this.edit(field);
    },

    cancel() {
        this.editing = null;
        this.error = null;
    },

    async save() {
        if (!this.editing || this.saving) return;

        const field = this.editing;

        // Sin cambios: no hace falta ir al servidor.
        if (this.draft !== '' && Number(this.draft) === Number(this.pricing[field])) {
            return this.cancel();
        }

        this.saving = true;

        try {
            const response = await fetch(url, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ [field]: this.draft }),
            });
            const data = await response.json();

            if (!response.ok) {
                this.error = data.errors?.[field]?.[0] ?? data.message ?? 'No se pudo guardar.';
                return;
            }

            this.pricing = data;
            this.editing = null;
            this.saved = true;
            setTimeout(() => (this.saved = false), 1200);
        } catch {
            this.error = 'Error de conexión. Probá de nuevo.';
        } finally {
            this.saving = false;
        }
    },
}));

/**
 * Punto de venta: búsqueda (o lector de código de barras), carrito, descuento y cobro.
 * Se usa en resources/views/pos/index.blade.php
 *
 * El precio que se muestra es orientativo: el servidor vuelve a calcular todo con los precios de la base.
 */
const normalize = (text) =>
    String(text ?? '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, ''); // saca las tildes: "cerámica" encuentra "ceramica"

let paymentKey = 0;

Alpine.data('posTerminal', ({ products, methods, storeUrl, customers, customerId, customerUrl, backorder }) => ({
    products, // [{ id, category_id, name, sku, barcode, price, stock, image, url, colors: [{ id, name, hex, stock, image }] }]
    methods, // [{ value, label, icon, givesChange }]
    customers, // [{ id, name, origin, detail, balance }] (balance > 0 = debe, < 0 = a favor)
    customerId: null,
    customerQuery: '',
    customerOpen: false,
    newCustomer: null, // alta rápida abierta: { name, phone, origin } o null
    creatingCustomer: false,
    backorder, // encargo que se viene a entregar: { id, customer_id, product_id, quantity } o null
    query: '',
    categoryId: null,
    cart: [], // [{ key, product, color, quantity }] (un renglón por producto y color)
    colorPicker: null, // producto que espera que se elija el color
    discountMode: '$', // '$' | '%'
    discountValue: '',
    method: null, // medio elegido cuando se paga con uno solo ('account' = todo a cuenta corriente)
    tendered: '', // "paga con" (efectivo)
    split: false,
    splitPayments: [], // [{ key, method, amount }]
    notes: '',
    saving: false,
    errors: {}, // errores de Laravel: { 'items.0.quantity': ['…'] }
    notice: null, // aviso corto (ej. "sin stock")
    lastSale: null, // respuesta del servidor al cobrar
    saleOpen: false, // celular: la venta tapa la pantalla (en la compu está siempre al costado)

    init() {
        // Con el pago dividido en una sola línea, si cambia el total la línea lo acompaña
        // (salvo que hayan escrito otro importe: ahí el cliente paga solo una parte).
        this.$watch('total', (total, previous) => {
            if (this.split && this.splitPayments.length === 1 && Number(this.splitPayments[0].amount) === previous) {
                this.splitPayments[0].amount = total;
            }
        });

        // El botón "atrás" del celular cierra la venta en vez de salir del POS y perder el carrito.
        window.addEventListener('popstate', () => (this.saleOpen = false));

        this.focusSearch();

        if (customerId) this.setCustomer(customerId);

        // Entrega de un encargo: el producto ya viene en el carrito (o falta elegir el color).
        const product = this.backorder && this.products.find((item) => item.id === this.backorder.product_id);
        if (product) this.add(product, this.backorder.quantity);
    },

    // --- Pantalla ------------------------------------------------------

    openSale() {
        this.saleOpen = true;
        history.pushState({ saleOpen: true }, '');
    },

    closeSale() {
        if (this.saleOpen) history.back(); // dispara el popstate de init()
    },

    // Con teclado o lector el cursor espera en el buscador; en el celular abriría el teclado y taparía todo.
    focusSearch() {
        // $refs se lee ahora: si el botón tocado desaparece (elegir el color), después ya no lo encuentra.
        const { search } = this.$refs;
        if (window.matchMedia('(hover: hover)').matches) this.$nextTick(() => search.focus());
    },

    // --- Productos -----------------------------------------------------

    get results() {
        const terms = normalize(this.query).split(/\s+/).filter(Boolean);

        return this.products
            .filter((product) => !this.categoryId || product.category_id === this.categoryId)
            .filter((product) => {
                const haystack = normalize(`${product.name} ${product.sku} ${product.barcode}`);

                return terms.every((term) => haystack.includes(term));
            })
            .slice(0, 60);
    },

    // Enter en el buscador: el lector de código de barras escribe el código y manda Enter.
    searchEnter() {
        const code = normalize(this.query.trim());
        if (!code) return;

        const exact = this.products.find((product) => normalize(product.barcode) === code || normalize(product.sku) === code);
        const match = exact ?? (this.results.length === 1 ? this.results[0] : null);

        if (match) {
            this.add(match);
            this.query = '';
        } else {
            this.flash(`No encontré "${this.query.trim()}".`);
        }
    },

    // Con colores, primero hay que elegir cuál se lleva.
    add(product, quantity = 1) {
        if (product.colors.length && product.stock > 0) {
            this.colorPicker = { product, quantity };
        } else {
            this.addLine(product, null, quantity);
        }
    },

    pickColor(color) {
        const { product, quantity } = this.colorPicker;

        this.closeColorPicker();
        this.addLine(product, color, quantity);
    },

    closeColorPicker() {
        this.colorPicker = null;
        this.focusSearch();
    },

    addLine(product, color, quantity) {
        const key = `${product.id}-${color?.id ?? ''}`;
        const line = this.cart.find((item) => item.key === key);
        const available = this.available(product, color);

        if ((line?.quantity ?? 0) >= available) return this.flash(this.stockText(product, color, available));

        if (line) {
            line.quantity = Math.min(line.quantity + quantity, available);
        } else {
            this.cart.push({ key, product, color, quantity: Math.min(quantity, available) });
        }

        this.errors = {};
    },

    inCart(product, color = null) {
        return this.cart
            .filter((line) => line.product.id === product.id && (!color || line.color?.id === color.id))
            .reduce((total, line) => total + Number(line.quantity), 0);
    },

    // Unidades que todavía no se repartieron por color: sirven para cualquiera.
    unassigned(product) {
        return product.stock - product.colors.reduce((total, color) => total + color.stock, 0);
    },

    // Hasta cuántas se pueden llevar de un color, contando los otros de esta venta.
    // La misma cuenta que Product::availableStock(), que es la que vale al cobrar.
    available(product, color) {
        const taken = this.cart
            .filter((line) => line.product.id === product.id && line.color?.id !== color?.id)
            .reduce((total, line) => total + Math.max(0, line.quantity - (line.color?.stock ?? 0)), 0);

        return Math.max(0, (color?.stock ?? 0) + this.unassigned(product) - taken);
    },

    label(product, color) {
        return color ? `${product.name} (${color.name})` : product.name;
    },

    stockText(product, color, available) {
        return available > 0 ? `${this.label(product, color)}: solo hay ${available} en stock.` : `${this.label(product, color)}: no hay stock.`;
    },

    // --- Cliente -------------------------------------------------------

    get customer() {
        return this.customers.find((customer) => customer.id === this.customerId) ?? null;
    },

    get customerResults() {
        const terms = normalize(this.customerQuery).split(/\s+/).filter(Boolean);

        return this.customers
            .filter((customer) => {
                const haystack = normalize(`${customer.name} ${customer.detail}`);

                return terms.every((term) => haystack.includes(term));
            })
            .slice(0, 8);
    },

    setCustomer(id) {
        this.customerId = id;
        this.newCustomer = null;
        this.customerQuery = '';
        this.customerOpen = false;
        this.errors = {};
        // Sin cliente no se puede dejar nada a cuenta.
        if (!this.customer && this.method === 'account') this.method = null;
    },

    // Alta rápida desde el mostrador: nombre, WhatsApp y origen; el resto se completa después en Clientes.
    startCustomer() {
        this.newCustomer = { name: this.customerQuery.trim(), phone: '', origin: 'store' };
        this.customerOpen = false;
    },

    // El WhatsApp es opcional: si el cliente no lo quiere dar, la venta no se traba.
    async createCustomer() {
        if (this.creatingCustomer || !this.newCustomer.name.trim()) return;
        this.creatingCustomer = true;

        try {
            const response = await fetch(customerUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify(this.newCustomer),
            });
            const data = await response.json();

            if (!response.ok) return this.flash(data.message ?? 'No se pudo crear el cliente.');

            this.customers.push(data);
            this.setCustomer(data.id);
        } catch {
            this.flash('Error de conexión. No se creó el cliente.');
        } finally {
            this.creatingCustomer = false;
        }
    },

    balanceText(balance) {
        const amount = round2(balance ?? 0);
        if (amount === 0) return 'al día';

        return amount > 0 ? `debe ${this.money(amount)}` : `${this.money(-amount)} a favor`;
    },

    // El encargo se cierra solo si se le vende ese producto a ese cliente.
    get deliversBackorder() {
        return Boolean(
            this.backorder &&
            this.customerId === this.backorder.customer_id &&
            this.cart.some((line) => line.product.id === this.backorder.product_id),
        );
    },

    // --- Carrito -------------------------------------------------------

    increment(line) {
        const available = this.available(line.product, line.color);
        if (line.quantity >= available) return this.flash(this.stockText(line.product, line.color, available));
        line.quantity++;
    },

    decrement(line) {
        if (line.quantity > 1) line.quantity--;
    },

    // Cantidad escrita a mano: entre 1 y el stock.
    fixQuantity(line) {
        const available = this.available(line.product, line.color);
        line.quantity = Math.max(1, Math.min(Math.floor(Number(line.quantity) || 1), available));
    },

    remove(index) {
        this.cart.splice(index, 1);
        this.errors = {};
        if (!this.cart.length) this.resetPayment();
    },

    clearCart() {
        this.cart = [];
        this.discountValue = '';
        this.notes = '';
        this.setCustomer(null);
        this.resetPayment();
    },

    lineError(index) {
        return this.errors[`items.${index}.quantity`]?.[0] ?? this.errors[`items.${index}.product_id`]?.[0];
    },

    // --- Totales -------------------------------------------------------

    get subtotal() {
        return round2(this.cart.reduce((total, line) => total + line.product.price * line.quantity, 0));
    },

    get discount() {
        const value = Number(this.discountValue) || 0;
        const amount = this.discountMode === '%' ? (this.subtotal * Math.min(value, 100)) / 100 : value;

        return round2(Math.min(Math.max(amount, 0), this.subtotal));
    },

    get total() {
        return round2(this.subtotal - this.discount);
    },

    get units() {
        return this.cart.reduce((total, line) => total + Number(line.quantity), 0);
    },

    // --- Pago ----------------------------------------------------------

    methodInfo(value) {
        return this.methods.find((method) => method.value === value);
    },

    pick(value) {
        this.method = value;
        if (!this.methodInfo(value)?.givesChange) this.tendered = '';
    },

    get isCash() {
        return !this.split && this.method && this.methodInfo(this.method)?.givesChange;
    },

    // Con cuánto puede pagar: billetes redondos por encima del total.
    get cashSuggestions() {
        if (!(this.total > 0)) return [];

        const options = [1000, 2000, 10000, 20000].map((bill) => Math.ceil(this.total / bill) * bill);

        return [...new Set(options)].filter((amount) => amount > this.total).slice(0, 3);
    },

    get change() {
        const tendered = Number(this.tendered);

        return this.tendered === '' || tendered < this.total ? null : round2(tendered - this.total);
    },

    get missingCash() {
        return this.tendered !== '' && Number(this.tendered) < this.total ? round2(this.total - Number(this.tendered)) : null;
    },

    startSplit() {
        this.split = true;
        this.splitPayments = [{ key: paymentKey++, method: this.methodInfo(this.method)?.value ?? 'cash', amount: this.total }];
        this.tendered = '';
    },

    // Descuenta lo que el cliente tiene a favor (ej.: la seña) y deja para cobrar la diferencia.
    useCredit() {
        const credit = -this.customer.balance;
        if (credit >= this.total) return this.pick('account');

        this.startSplit();
        this.splitPayments[0].amount = round2(this.total - credit);
    },

    stopSplit() {
        this.split = false;
        this.splitPayments = [];
    },

    addSplitPayment() {
        const used = this.splitPayments.map((payment) => payment.method);
        const next = this.methods.find((method) => !used.includes(method.value))?.value ?? 'cash';

        this.splitPayments.push({ key: paymentKey++, method: next, amount: Math.max(0, this.remaining) });
    },

    removeSplitPayment(index) {
        this.splitPayments.splice(index, 1);
        if (!this.splitPayments.length) this.stopSplit();
    },

    get paid() {
        return round2(this.splitPayments.reduce((total, payment) => total + (Number(payment.amount) || 0), 0));
    },

    get remaining() {
        return round2(this.total - this.paid);
    },

    // Lo que no se paga ahora y va a la cuenta corriente del cliente.
    get onAccount() {
        if (!this.customer) return 0;
        if (this.split) return Math.max(0, this.remaining);

        return this.method === 'account' ? this.total : 0;
    },

    resetPayment() {
        this.method = null;
        this.tendered = '';
        this.stopSplit();
    },

    get payments() {
        if (this.split) {
            return this.splitPayments.map(({ method, amount }) => ({ method, amount: Number(amount) || 0 }));
        }

        if (!this.method || this.method === 'account') return [];

        return [{ method: this.method, amount: this.total, tendered: this.isCash && this.tendered !== '' ? Number(this.tendered) : null }];
    },

    // Qué falta para poder cobrar (o null si está todo listo).
    get blocker() {
        if (!this.cart.length) return 'Agregá productos';
        // Si no, la venta saldría sin el cliente que se estaba cargando.
        if (this.newCustomer) return 'Guardá o cancelá el cliente nuevo';
        if (!(this.total > 0)) return 'El total tiene que ser mayor a cero';
        if (!this.payments.length && !this.onAccount) return 'Elegí cómo paga';
        if (this.payments.some((payment) => !(payment.amount > 0))) return 'Poné cuánto paga';
        if (this.split && !this.onAccount && Math.abs(this.remaining) >= 0.01) {
            return this.remaining > 0 ? `Faltan ${this.money(this.remaining)}` : `Sobran ${this.money(-this.remaining)}`;
        }
        if (this.missingCash !== null) return `Con lo que paga no alcanza`;

        return null;
    },

    get chargeLabel() {
        if (!this.onAccount) return `Cobrar ${this.money(this.total)}`;
        if (!this.payments.length) return `Dejar ${this.money(this.onAccount)} a cuenta`;

        return `Cobrar ${this.money(this.paid)} y dejar ${this.money(this.onAccount)} a cuenta`;
    },

    async charge() {
        if (this.blocker || this.saving) return;

        this.saving = true;
        this.errors = {};

        try {
            const response = await fetch(storeUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({
                    items: this.cart.map(({ product, color, quantity }) => ({ product_id: product.id, color_id: color?.id ?? null, quantity })),
                    discount: this.discount,
                    payments: this.payments,
                    customer_id: this.customerId,
                    on_account: this.onAccount,
                    backorder_id: this.deliversBackorder ? this.backorder.id : null,
                    notes: this.notes || null,
                }),
            });
            const data = await response.json();

            if (!response.ok) {
                this.errors = data.errors ?? { general: [data.message ?? 'No se pudo registrar la venta.'] };
                return;
            }

            // El stock de la pantalla queda igual al de la base.
            Object.entries(data.stocks).forEach(([id, stock]) => {
                const product = this.products.find((item) => item.id === Number(id));
                if (!product) return;
                product.stock = stock;
                product.colors.forEach((color) => (color.stock = data.color_stocks[color.id] ?? color.stock));
            });

            if (data.customer && this.customer) this.customer.balance = data.customer.balance;
            if (this.deliversBackorder) this.backorder = null;

            this.lastSale = data;
            this.clearCart();
            this.$nextTick(() => this.$refs.newSale.focus());
        } catch {
            this.errors = { general: ['Error de conexión. La venta no se registró: probá de nuevo.'] };
        } finally {
            this.saving = false;
        }
    },

    // Errores que no son de una línea del carrito (pagos, descuento, conexión).
    get generalErrors() {
        return Object.entries(this.errors)
            .filter(([field]) => !field.startsWith('items.'))
            .map(([, messages]) => messages[0]);
    },

    newSale() {
        this.lastSale = null;
        this.closeSale();
        this.focusSearch();
    },

    printTicket() {
        window.open(`${this.lastSale.ticket_url}?imprimir=1`, 'ticket', 'width=420,height=640');
    },

    // --- Varios --------------------------------------------------------

    flash(message) {
        this.notice = message;
        clearTimeout(this.noticeTimer);
        this.noticeTimer = setTimeout(() => (this.notice = null), 2500);
    },

    money(value) {
        return currency.format(value || 0);
    },
}));

/**
 * Un campo del listado de productos que se guarda al cambiarlo, sin entrar a editar:
 * la categoría (desplegable) o "Web" (publicado en la tienda). Si falla, vuelve al valor anterior.
 */
Alpine.data('quickField', (url, field, value) => ({
    value,
    saving: false,
    saved: false,
    error: null,

    async save(newValue) {
        const previous = this.value;
        this.value = newValue;
        this.saving = true;
        this.error = null;

        try {
            const response = await fetch(url, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ [field]: newValue }),
            });
            const data = await response.json();

            if (!response.ok) {
                this.value = previous;
                this.error = data.errors?.[field]?.[0] ?? data.message ?? 'No se pudo guardar.';
                return;
            }

            this.value = data[field];
            this.saved = true;
            setTimeout(() => (this.saved = false), 1200);
        } catch {
            this.value = previous;
            this.error = 'Error de conexión. Probá de nuevo.';
        } finally {
            this.saving = false;
        }
    },
}));

/**
 * Corazón del listado de productos del ERP: marca el producto como destacado
 * ("Lo más buscado" en la portada de la tienda).
 */
Alpine.data('featuredToggle', (url, featured) => ({
    featured,
    saving: false,

    async toggle() {
        if (this.saving) return;

        this.saving = true;
        this.featured = !this.featured; // se ve al instante; si falla, vuelve atrás

        try {
            const response = await fetch(url, {
                method: 'PATCH',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
            });
            if (!response.ok) throw new Error();

            this.featured = (await response.json()).is_featured;
        } catch {
            this.featured = !this.featured;
        } finally {
            this.saving = false;
        }
    },
}));

/**
 * Favoritos de la tienda: el corazón de cada producto. No hay cuentas de clientes todavía,
 * así que se guardan en el navegador del visitante (localStorage).
 */
const FAVORITES_KEY = 'decobazar:favoritos';

const readFavorites = () => {
    try {
        return JSON.parse(localStorage.getItem(FAVORITES_KEY)) ?? [];
    } catch {
        return [];
    }
};

Alpine.data('favoriteButton', (productId) => ({
    active: readFavorites().includes(productId),

    toggle() {
        const others = readFavorites().filter((id) => id !== productId);
        this.active = !this.active;

        try {
            localStorage.setItem(FAVORITES_KEY, JSON.stringify(this.active ? [...others, productId] : others));
        } catch {
            // Navegación privada o almacenamiento bloqueado: el corazón funciona igual en esta página.
        }
    },
}));

/**
 * Carrusel horizontal (categorías de la portada): flechas que aparecen solo si hay más
 * para ver de ese lado. El deslizamiento con el dedo o la ruedita sigue funcionando igual.
 */
Alpine.data('carousel', () => ({
    canPrev: false,
    canNext: false,

    init() {
        this.update();
        this.$refs.track.addEventListener('scroll', () => this.update(), { passive: true });
        window.addEventListener('resize', () => this.update());
    },

    update() {
        const track = this.$refs.track;
        this.canPrev = track.scrollLeft > 4;
        this.canNext = track.scrollLeft + track.clientWidth < track.scrollWidth - 4;
    },

    // Avanza casi una pantalla, dejando a la vista el último círculo como referencia.
    scroll(direction) {
        const track = this.$refs.track;
        track.scrollBy({ left: direction * track.clientWidth * 0.8, behavior: 'smooth' });
    },
}));

/**
 * Carrito de la tienda: el número de la bolsa del encabezado y el aviso "Agregaste…".
 * Arranca con la cantidad que manda el servidor en <body data-cart-count="…">.
 */
Alpine.store('cart', {
    count: Number(document.body?.dataset.cartCount ?? 0),
    message: null,
    error: false,
    timer: null,

    notify(message, error = false) {
        this.message = message;
        this.error = error;
        clearTimeout(this.timer);
        this.timer = setTimeout(() => (this.message = null), 4000);
    },
});

/**
 * Ficha de la tienda: fotos y color elegido. Al tocar un color se ven sus fotos y después las generales.
 * Si un color se agotó se puede mirar, pero no agregar al carrito.
 * Se usa en resources/views/shop/products/show.blade.php; las fotos vienen de Product::gallery().
 */
Alpine.data('productGallery', (gallery, colors, stock) => ({
    color: (colors.find((color) => color.available > 0) ?? colors[0])?.id ?? null, // [{ id, name, available }]
    current: 0,

    get photos() {
        const own = gallery.filter((photo) => photo.color === this.color || photo.color === null);

        return own.length ? own : gallery; // color todavía sin fotos
    },

    get photo() {
        return this.photos[this.current] ?? {};
    },

    get colorName() {
        return colors.find((color) => color.id === this.color)?.name;
    },

    // Cuántas se pueden comprar de lo elegido.
    get available() {
        return colors.find((color) => color.id === this.color)?.available ?? stock;
    },

    // Mantiene el tipo de foto: si estaba mirando la cama, ve la cama del otro color.
    pick(id) {
        this.color = id;
        if (this.current >= this.photos.length) this.current = 0;
    },
}));

/**
 * Botón "Agregar al carrito" (tarjetas y ficha). Manda el formulario con fetch para no
 * recargar la página; si falla JavaScript, el formulario funciona igual de forma común.
 */
Alpine.data('addToCart', () => ({
    busy: false,

    async submit(event) {
        if (this.busy) return;
        this.busy = true;

        // "Comprar ahora" trae la dirección del carrito: agrega y va directo ahí.
        const goTo = event?.submitter?.dataset.goTo;

        try {
            const response = await fetch(this.$root.action, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(this.$root),
            });
            // 419 = la sesión venció (la página estuvo abierta mucho tiempo).
            if (response.status === 419) {
                Alpine.store('cart').notify('La página estuvo abierta mucho tiempo. Recargala y probá de nuevo.', true);
                return;
            }

            const data = await response.json();

            if (data.count !== undefined) Alpine.store('cart').count = data.count;
            if (response.ok && goTo) {
                window.location = goTo;
                return;
            }
            Alpine.store('cart').notify(data.message ?? 'No se pudo agregar. Probá de nuevo.', !response.ok);
        } catch {
            Alpine.store('cart').notify('No se pudo agregar. Revisá tu conexión.', true);
        } finally {
            this.busy = false;
        }
    },
}));

/**
 * Contador de visitas de la tienda (ERP → Visitas). El body de la tienda trae data-visit-url; el del ERP no.
 * Con ?no-contarme=1 este navegador deja de contar (para el dueño); con ?no-contarme=0 vuelve.
 */
const visitUrl = document.body?.dataset.visitUrl;

if (visitUrl) {
    const params = new URLSearchParams(location.search);
    let isIgnored = false;

    // localStorage puede estar bloqueado (modo privado): en ese caso se cuenta igual.
    try {
        if (params.has('no-contarme')) {
            localStorage.setItem('no-contarme', params.get('no-contarme'));
            const message = params.get('no-contarme') === '1' ? 'Listo: tus visitas desde acá no se cuentan.' : 'Listo: tus visitas desde acá se vuelven a contar.';
            document.addEventListener('alpine:initialized', () => Alpine.store('cart').notify(message));
        }
        isIgnored = localStorage.getItem('no-contarme') === '1';
    } catch {}

    if (!isIgnored) {
        fetch(visitUrl, {
            method: 'POST',
            keepalive: true,   // que llegue aunque pase a otra página enseguida
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({
                path: location.pathname.slice(0, 300),
                tag: params.get('utm_source')?.slice(0, 100),
                referrer: document.referrer.slice(0, 2000),
            }),
        }).catch(() => {});

        // Consultas: cualquier link a WhatsApp de la tienda, menos los que mandan un pedido o una devolución.
        document.addEventListener('click', (event) => {
            const link = event.target.closest('a[href^="https://wa.me/"]:not([data-not-inquiry])');
            if (!link) return;

            fetch(document.body.dataset.whatsappVisitUrl, {
                method: 'POST',
                keepalive: true,
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ product_id: link.dataset.inquiryProduct }),   // solo en la ficha
            }).catch(() => {});
        });
    }
}

window.Alpine = Alpine;
Alpine.start();
