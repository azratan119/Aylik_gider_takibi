// Para birimi ve görünüm tercihi localStorage'da saklanır.
// Parola veya oturum bilgisi buraya yazılmaz.
var currency = 'TRY';
var view = 'card';

// Sayfa açılınca kayıtlı tercihi oku
var saved = localStorage.getItem('abonelik_tercih');
if (saved) {
    try {
        var pref = JSON.parse(saved);
        if (rates[pref.currency] && (pref.view == 'card' || pref.view == 'list')) {
            currency = pref.currency;
            view = pref.view;
        }
    } catch (e) {
        // bozuk kayıt varsa varsayılan değerler kalır
    }
}

function savePref() {
    localStorage.setItem('abonelik_tercih', JSON.stringify({ currency: currency, view: view }));
}

function updatePage() {
    // Tutarları seçili para birimine çevir
    var moneyList = document.querySelectorAll('.money');
    for (var i = 0; i < moneyList.length; i++) {
        var value = parseFloat(moneyList[i].dataset.try) / rates[currency];
        moneyList[i].textContent = value.toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ' + currency;
    }
    document.getElementById('currencySelect').value = currency;

    // Seçili görünüm butonunu vurgula
    var btns = document.querySelectorAll('[data-view]');
    for (var b = 0; b < btns.length; b++) {
        if (btns[b].dataset.view == view) {
            btns[b].classList.add('active');
        } else {
            btns[b].classList.remove('active');
        }
    }

    // Kart / liste görünümü
    var items = document.getElementById('items');
    if (items) {
        if (view == 'list') {
            items.classList.add('list-view');
        } else {
            items.classList.remove('list-view');
        }
    }
}

document.getElementById('currencySelect').addEventListener('change', function () {
    currency = this.value;
    savePref();
    updatePage();
});

var viewButtons = document.querySelectorAll('[data-view]');
for (var i = 0; i < viewButtons.length; i++) {
    viewButtons[i].addEventListener('click', function () {
        view = this.dataset.view;
        savePref();
        updatePage();
    });
}

updatePage();
