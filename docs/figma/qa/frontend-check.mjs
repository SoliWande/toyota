import assert from 'node:assert/strict';
import { isCustomerPlate } from '../../../resources/js/registration-validation.js';
import { normalizePhone, isPersonalFacebook, collectErrors, renderValidation } from '../../../resources/js/dealer-registration.js';

for (const plate of ['51D-123.45', '30A-123.45', '51D12345', '51d-123.45', '30A-1234', ' 51k - 987.65 ', '51LD-123.45']) {
    assert.equal(isCustomerPlate(plate), true, plate);
}
for (const plate of ['51D-xxx.xx', '51D-XXX.XX', '51D-123.XX', '51D-**.***', '51D-12', '123456789', 'ABC-123.45',
    'test', 'xxxxx', '51D-123456', '51D-12?45', '51D-12.345', '51D-12-345', '51D--12345']) {
    assert.equal(isCustomerPlate(plate), false, plate);
}
for (const url of ['facebook.com/h', 'facebook.com/abc', 'facebook.com/a.b.c.d', 'facebook.com/', 'facebook.com/reel/123456',
    'https://mbasic.facebook.com/username', 'mobile.facebook.com/username', 'facebook.com/settings', 'facebook.com/video',
    'facebook.com/posts', 'facebook.com/profile.php?id=abc', 'facebook.com/marketplace', 'facebook.com/share/p/abc']) {
    assert.equal(isPersonalFacebook(url), false, url);
}
for (const url of ['facebook.com/a.b.c.d.e', 'www.facebook.com/share/aB1/', 'web.facebook.com/profile.php?id=123&ref=abc']) {
    assert.equal(isPersonalFacebook(url), true, url);
}
for (const phone of ['0901.234.567', '+84 901 234 567', '0084 (901) 234-567']) assert.equal(normalizePhone(phone), '0901234567');
for (const url of ['https://www.facebook.com/username', 'https://facebook.com/username', 'https://web.facebook.com/username',
    'https://m.facebook.com/username', 'https://www.facebook.com/profile.php?id=123456789', 'https://www.facebook.com/share/xxxxx/',
    ' https://www.facebook.com/username?mibextid=xxxxx ', 'https://www.facebook.com/username/', 'facebook.com/example.customer', 'https://m.facebook.com/example.customer', 'https://www.facebook.com/profile.php?id=12345']) assert.equal(isPersonalFacebook(url), true, url);
for (const url of ['https://facebook.com.evil.test/customer', 'https://facebook.com/groups/group', 'https://facebook.com/login.php', 'https://evil.test@facebook.com/customer', 'https://facebook.com/profile.php?id=1&id=2', 'https://facebook.com/profile.php?id=0', 'javascript:alert(1)', 'data:text/html,facebook.com/user', 'https://facebook.com@evil.test/user', 'https://facebook.com/people/customer/123']) assert.equal(isPersonalFacebook(url), false, url);
const field = (name, value, extra = {}) => ({ name, value, required:true, type:'text', disabled:false, validity:{ valid:true }, ...extra });
const elements = [field('address_line', ''), field('ward_code', '', { disabled:true }), field('facebook_url', 'not-a-url'), field('consent', '1', { type:'checkbox', checked:false })];
elements.namedItem = (name) => elements.find((item) => item.name === name);
const errors = collectErrors({ elements });
assert.deepEqual(Object.keys(errors), ['address_line', 'ward_code', 'facebook_url', 'consent']);
assert.equal(errors.facebook_url, 'Vui lòng nhập đường dẫn trang Facebook cá nhân hợp lệ.');
assert.match(errors.consent, /đồng ý/);
assert.equal(Object.hasOwn(errors, 'license_plate'), false, 'No fabricated duplicate plate result');
// Step One has specific inline messages and no summary; Step Two above retains its own validation.
globalThis.RadioNodeList = class extends Array {};
let focused;
const control = (name, value, extra = {}) => ({ ...field(name, value, extra),
    attrs: {}, setAttribute(key, value) { this.attrs[key] = value; }, focus() { focused = this.name; } });
const name = control('customer_name', '');
const phone = control('phone', '');
const car = control('vehicle_description', 'FJ', { type: 'radio', checked: false });
const firstElements = [name, phone, car];
const radios = new RadioNodeList(car);
firstElements.namedItem = (key) => key === 'vehicle_description' ? radios : firstElements.find((item) => item.name === key);
const outputs = firstElements.map((item) => ({ dataset: { errorFor: item.name }, textContent: '', hidden: true }));
const firstForm = {
    elements: firstElements,
    matches: (selector) => selector === '[data-step-one]',
    querySelector: (selector) => selector.includes(':checked') && car.checked ? car : null,
    querySelectorAll: (selector) => selector === '[data-error-for]' ? outputs : firstElements,
};
assert.deepEqual(collectErrors(firstForm), { customer_name: 'Vui lòng nhập họ tên.', phone: 'Vui lòng nhập số điện thoại.', vehicle_description: 'Vui lòng chọn dòng xe.' });
renderValidation(firstForm, collectErrors(firstForm), true);
assert.equal(focused, 'customer_name');
assert.equal(name.attrs['aria-invalid'], 'true');
assert.equal(car.attrs['aria-invalid'], 'true');
name.value = 'Synthetic Customer'; phone.value = 'invalid'; car.checked = true;
assert.deepEqual(collectErrors(firstForm), { phone: 'Số điện thoại không hợp lệ.' });
renderValidation(firstForm, collectErrors(firstForm), true);
assert.equal(focused, 'phone');
assert.equal(phone.value, 'invalid');
assert.equal(name.value, 'Synthetic Customer');
assert.equal(name.attrs['aria-invalid'], 'false');
assert.equal(outputs[0].hidden, true);
phone.value = '+84 901 234 567';
assert.deepEqual(collectErrors(firstForm), {});
console.log('PASS Step One inline messages, first-error focus, retained values and aria state');
