/**
 * Каталог залов: связанные фильтры «область → город → район» и живой поиск без перезагрузки.
 * Раньше этот код стоял прямо в views/venues/index.php и его блокировал Content-Security-Policy.
 * Данные берёт из <script type="application/json" id="catalog-data">, карточки строит
 * из <template id="venue-card-template"> — та же разметка, что рисует сервер (views/venues/_card.php).
 */
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('catalog-filter-form');
    const resultsBox = document.getElementById('catalog-results');
    const dataEl = document.getElementById('catalog-data');
    const cardTpl = document.getElementById('venue-card-template');
    const emptyTpl = document.getElementById('catalog-empty-template');
    if (!form || !resultsBox || !dataEl || !cardTpl || !emptyTpl) {
        return;
    }

    let data;
    try {
        data = JSON.parse(dataEl.textContent || '{}');
    } catch (err) {
        return; // без настроек форма просто отправляется обычным способом
    }

    const geo = data.geo || {};
    const labels = data.labels || {};
    const fallbacks = data.fallbackPhotos || [];
    const countLabel = document.getElementById('catalog-count-label');
    const baseUrl = document.querySelector('meta[name="base-url"]')?.content || '';
    const regionSel = document.getElementById('f-region');
    const citySel = document.getElementById('f-city');
    const distSel = document.getElementById('f-district');

    const money = (n) => Number(n || 0).toLocaleString('ru-RU').replace(/ /g, ' ');

    function rebuildSelect(sel, items, placeholder, keepValue = '') {
        sel.replaceChildren(new Option(placeholder, ''));
        (items || []).forEach((item) => sel.add(new Option(item, item)));
        if (keepValue && (items || []).includes(keepValue)) {
            sel.value = keepValue;
        }
    }

    function fillCard(v, idx) {
        const node = cardTpl.content.firstElementChild.cloneNode(true);
        const field = (name) => node.querySelector(`[data-field="${name}"]`);

        const photo = v.main_photo
            ? `${baseUrl}/${String(v.main_photo).replace(/^\/+/, '')}`
            : fallbacks[idx % fallbacks.length];
        const img = field('photo');
        img.src = photo;
        img.alt = v.name || '';
        // если файла фото нет на диске — показываем запасное
        img.addEventListener('error', () => {
            const fb = fallbacks[idx % fallbacks.length];
            if (fb && !img.src.endsWith(fb)) {
                img.src = fb;
            }
        }, { once: true });

        ['media-link', 'detail-link'].forEach((n) => { field(n).href = v.detail_url; });
        field('book-link').href = v.book_url;

        const nameLink = field('name');
        nameLink.href = v.detail_url;
        nameLink.textContent = v.name || '';

        field('category').textContent = v.category || '';
        field('verified').hidden = !v.is_verified;
        field('deposit').textContent = Number(v.deposit_amount) > 0
            ? String(labels.depositTpl || '').replace(':amount', money(v.deposit_amount))
            : (labels.noDeposit || '');

        const hasRating = v.avg_rating !== null && v.avg_rating !== undefined && Number(v.avg_rating) > 0;
        field('rating').hidden = !hasRating;
        field('rating-value').textContent = hasRating
            ? `${Number(v.avg_rating).toFixed(1)} (${v.reviews_count})`
            : '';

        let location = [v.region, v.city, v.district].filter(Boolean).join(', ');
        if (v.address) {
            location += (location ? ' — ' : '') + v.address;
        }
        field('location').textContent = location;
        field('capacity').textContent = `${labels.capacity}: ${v.capacity_min}–${v.capacity_max} ${labels.guests}`;
        field('price').textContent = `${money(v.price_per_person)} ${labels.currency}`;

        return node;
    }

    let lastRequest = 0;

    async function fetchVenues() {
        const requestId = ++lastRequest;
        const params = new URLSearchParams(new FormData(form));
        let res;
        try {
            res = await fetch(`${baseUrl}/api/venues.php?${params.toString()}`, {
                headers: { Accept: 'application/json' },
            });
        } catch (err) {
            return;
        }
        if (!res.ok || requestId !== lastRequest) {
            return;
        }
        const payload = await res.json();
        if (!payload.ok || requestId !== lastRequest) {
            return;
        }

        if (countLabel) {
            countLabel.textContent = String(labels.foundTpl || '').replace(':count', payload.count);
        }

        // адрес страницы совпадает с фильтрами — им можно поделиться, и «Назад» работает
        const query = params.toString();
        window.history.replaceState(null, '', query ? `${form.action}?${query}` : form.action);

        if (!payload.venues.length) {
            resultsBox.replaceChildren(emptyTpl.content.firstElementChild.cloneNode(true));
            return;
        }
        resultsBox.replaceChildren(...payload.venues.map(fillCard));
    }

    if (regionSel && citySel && distSel) {
        regionSel.addEventListener('change', () => {
            const reg = regionSel.value;
            if (!reg || !geo[reg]) {
                rebuildSelect(citySel, data.cities, labels.allCities);
                rebuildSelect(distSel, data.districts, labels.allDistricts);
            } else {
                rebuildSelect(citySel, geo[reg].cities, labels.allCities);
                rebuildSelect(distSel, geo[reg].districts, labels.allDistricts);
            }
            fetchVenues();
        });

        citySel.addEventListener('change', () => {
            const reg = regionSel.value;
            const city = citySel.value;
            if (!city) {
                rebuildSelect(distSel, reg && geo[reg] ? geo[reg].districts : data.districts, labels.allDistricts);
            } else {
                for (const [regionName, region] of Object.entries(geo)) {
                    if ((region.cities || []).includes(city)) {
                        regionSel.value = regionName;
                        rebuildSelect(citySel, region.cities, labels.allCities, city);
                        const list = region.city_districts && region.city_districts[city]
                            ? region.city_districts[city]
                            : region.districts;
                        rebuildSelect(distSel, list, labels.allDistricts);
                        break;
                    }
                }
            }
            fetchVenues();
        });
    }

    form.querySelectorAll('select:not(#f-region):not(#f-city), input[type="checkbox"], input[type="date"]').forEach((el) => {
        el.addEventListener('change', fetchVenues);
    });

    let timer;
    form.querySelectorAll('input[type="text"], input[type="number"]').forEach((el) => {
        el.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(fetchVenues, 300);
        });
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        fetchVenues();
    });
});
