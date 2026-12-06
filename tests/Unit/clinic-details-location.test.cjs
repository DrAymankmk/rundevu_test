const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const { test } = require('node:test');

const view = fs.readFileSync('resources/views/main_admin/clinics/details.blade.php', 'utf8');
const script = view.slice(view.indexOf('let clinicDetailsMap,'), view.indexOf('</script>', view.indexOf('let clinicDetailsMap,')))
    .replace("@json(__('main.location_lookup_failed'))", JSON.stringify('Location lookup failed'));

function setup(lat = '24.68123', lng = '46.72123') {
    const elements = {};
    for (const [id, value] of Object.entries({ clinic_details_lat: lat, clinic_details_lng: lng,
        clinic_details_address: 'Saved street address', 'clinic-details-form': '', clinic_details_map: '' })) {
        elements[id] = { value, listeners: {}, validity: '', submissions: 0,
            addEventListener(name, callback) { this.listeners[name] = callback; },
            setCustomValidity(message) { this.validity = message; }, reportValidity() {},
            requestSubmit() { if (submit().prevented === false) this.submissions++; } };
    }
    const pending = [];
    const instances = {};
    class Map {
        constructor(element, options) {
            this.options = options;
            this.listeners = {};
            if (new.target === Map) instances.map = this;
        }
        addListener(name, callback) { this.listeners[name] = callback; }
        panTo() {}
        setZoom() {}
    }
    class Marker extends Map {
        constructor(options) { super(null, options); instances.marker = this; }
        setPosition(position) { this.position = position; }
        setMap(map) { this.map = map; }
    }
    class Autocomplete extends Map {
        constructor() { super(); instances.autocomplete = this; }
        getPlace() { return this.place; }
    }
    const context = vm.createContext({ document: { getElementById: id => elements[id] },
        google: { maps: { Map, Marker, Geocoder: class { geocode(request, callback) { pending.push({ request, callback }); } }, places: { Autocomplete } } } });
    vm.runInContext(script + '\ninitClinicDetailsLocationMap();', context);
    function submit() {
        const event = { prevented: false, preventDefault() { this.prevented = true; } };
        elements['clinic-details-form'].listeners.submit(event);
        return event;
    }
    function type(address) { elements.clinic_details_address.value = address; elements.clinic_details_address.listeners.input(); }
    function resolve(status = 'OK', lat = 25, lng = 47) {
        pending.shift().callback([{ formatted_address: 'Resolved address', geometry: { location: { lat: () => lat, lng: () => lng } } }], status);
    }
    return { elements, instances, pending, submit, type, resolve };
}

test('saving an unchanged address preserves exact saved coordinates without geocoding', () => {
    const app = setup();
    assert.equal(app.submit().prevented, false);
    assert.equal(app.pending.length, 0);
    assert.equal(app.elements.clinic_details_lat.value, '24.68123');
});

test('zero coordinates are valid and are not replaced by the default city', () => {
    const app = setup('0', '0');
    assert.equal(app.instances.map.options.center.lat, 0);
    assert.equal(app.instances.map.options.center.lng, 0);
});

test('missing saved coordinates do not display a default location as a selected pin', () => {
    const app = setup('', '');
    assert.equal(app.instances.marker.options.map, null);
    assert.equal(app.submit().prevented, true);
    assert.equal(app.pending.length, 1);
});

test('a failed address lookup blocks submission and retains the previous coordinates', () => {
    const app = setup();
    app.type('Unknown address');
    assert.equal(app.submit().prevented, true);
    app.resolve('ZERO_RESULTS');
    assert.equal(app.elements['clinic-details-form'].submissions, 0);
    assert.equal(app.elements.clinic_details_address.validity, 'Location lookup failed');
    assert.equal(app.elements.clinic_details_lat.value, '24.68123');
});

test('a successful lookup updates coordinates before requesting a validated submission', () => {
    const app = setup();
    app.type('New address');
    app.submit();
    app.resolve();
    assert.equal(app.elements.clinic_details_lat.value, 25);
    assert.equal(app.elements.clinic_details_lng.value, 47);
    assert.equal(app.elements['clinic-details-form'].submissions, 1);
});

test('dragging a pin keeps its exact coordinates even when reverse geocoding fails', () => {
    const app = setup();
    app.instances.marker.listeners.dragend({ latLng: { lat: () => 24.123456, lng: () => 46.654321 } });
    app.resolve('ZERO_RESULTS');
    assert.equal(app.submit().prevented, false);
    assert.equal(app.elements.clinic_details_lat.value, 24.123456);
    assert.equal(app.elements.clinic_details_lng.value, 46.654321);
});

test('an old reverse lookup cannot overwrite a newly typed address', () => {
    const app = setup();
    app.instances.map.listeners.click({ latLng: { lat: () => 25, lng: () => 47 } });
    app.type('Newer typed address');
    app.resolve();
    assert.equal(app.elements.clinic_details_address.value, 'Newer typed address');
});

test('editing an address during lookup prevents a stale result from saving the form', () => {
    const app = setup();
    app.type('First address');
    app.submit();
    app.type('Second address');
    app.resolve();
    assert.equal(app.elements['clinic-details-form'].submissions, 0);
    assert.equal(app.elements.clinic_details_address.value, 'Second address');
    assert.equal(app.submit().prevented, true);
    app.resolve();
    assert.equal(app.elements['clinic-details-form'].submissions, 1);
});
