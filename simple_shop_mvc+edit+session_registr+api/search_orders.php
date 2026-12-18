<?php
session_start();
if (empty($_SESSION['logged_in'])) {
    header('Location: index.php?page=login');
    exit;
}
include 'views/header.php';
?>
<h1>Заказы покупателя</h1>
<form id="search" class="d-flex flex-wrap gap-2 my-3">
    <select name="field" class="form-select w-auto" aria-label="Поиск по">
        <option value="customer_id">ID покупателя</option>
        <option value="name">Полное имя</option>
    </select>
    <input required name="value" class="form-control w-auto" aria-label="Значение"
           value="<?= (int)($_SESSION['customer_id'] ?? 0) ?: '' ?>">
    <button class="btn btn-primary">Найти заказы</button>
</form>
<p id="status" role="status"></p>
<div class="table-responsive">
    <table class="table" hidden>
        <thead><tr><th>Заказ</th><th>Дата</th><th>Товар</th><th>Количество</th><th>Сумма, ₽</th></tr></thead>
        <tbody></tbody>
    </table>
</div>
<script>
const form = document.querySelector('#search');
const message = document.querySelector('#status');
const table = document.querySelector('table');
form.onsubmit = async event => {
    event.preventDefault();
    const params = new URLSearchParams({page: 'api', action: 'orders'});
    params.set(form.elements.field.value, form.elements.value.value.trim());
    table.hidden = true;
    table.tBodies[0].replaceChildren();
    message.textContent = 'Идёт поиск…';
    form.querySelector('button').disabled = true;
    try {
        const response = await fetch('index.php?' + params);
        const data = await response.json();
        if (!response.ok || !data.success) {
            message.textContent = data.error + (data.customer_ids ? ': ' + data.customer_ids.join(', ') : '');
            return;
        }
        message.textContent = data.customer.name + ' (ID ' + data.customer.id + '). Заказов: ' + data.count;
        for (const order of data.orders) {
            const row = table.tBodies[0].insertRow();
            for (const value of [order.id, order.order_date, order.product_name, order.quantity, order.total.toFixed(2)]) {
                row.insertCell().textContent = value;
            }
        }
        table.hidden = !data.count;
    } catch {
        message.textContent = 'Не удалось получить ответ от сервера';
    } finally {
        form.querySelector('button').disabled = false;
    }
};
</script>
<?php include 'views/footer.php'; ?>
