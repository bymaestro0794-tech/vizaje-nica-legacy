<?php
$creatorOrderLabels = $lclang === 'ro'
    ? ['Comandă', 'Link', 'Suma comenzii', 'Comision']
    : ['Заказ', 'Ссылка', 'Сумма заказа', 'Начислено'];
?>
<div class="creator-account__card" data-creator-dashboard-root
    data-dashboard-url="/account/creator-link/dashboard"
    data-create-url="/account/creator-link/create"
    data-revoke-prefix="/account/creator-link/revoke/"
    data-csrf-token="<?= htmlspecialchars((string) ($creator_csrf_token ?? ''), ENT_QUOTES, 'UTF-8') ?>"
    data-locale="<?= htmlspecialchars($lclang === 'ro' ? 'ro' : 'ru', ENT_QUOTES, 'UTF-8') ?>">
    <header class="creator-account__header">
        <div>
            <h1 class="creator-account__title"><?= $lclang === 'ro' ? 'Panoul creatorului' : 'Кабинет креатора' ?></h1>
        </div>
    </header>
    <p class="creator-account__description"><?= $lclang === 'ro'
        ? 'Gestionează linkurile, comenzile și plățile'
        : 'Управление ссылками, заказами и выплатами' ?></p>
    <?php if (!empty($creator_public_share_url)) : ?>
        <section class="creator-account__section creator-account__share">
            <h4><?= $lclang === 'ro' ? 'Link pentru profilul Instagram' : 'Ссылка для шапки Instagram' ?></h4>
            <input class="form-control" readonly value="<?= html_escape($creator_public_share_url) ?>" aria-label="<?= $lclang === 'ro' ? 'Link public' : 'Публичная ссылка' ?>" data-creator-public-link>
            <button type="button" class="creator-account__text-button" data-creator-copy-public
                data-copied="<?= $lclang === 'ro' ? 'Copiat' : 'Скопировано' ?>"><?= $lclang === 'ro' ? 'Copiază linkul' : 'Скопировать ссылку' ?></button>
        </section>
        <script>
        document.querySelector('[data-creator-copy-public]')?.addEventListener('click', async event => {
            const field = document.querySelector('[data-creator-public-link]');
            field.select();
            try {
                await navigator.clipboard.writeText(field.value);
                event.target.textContent = event.target.dataset.copied;
            } catch (_) {
                field.focus();
            }
        });
        </script>
    <?php endif; ?>
    <section class="creator-account__section creator-account__share" aria-labelledby="creator-global-link-title">
        <h4 id="creator-global-link-title"><?= $lclang === 'ro' ? 'Link general pentru bio' : 'Общая ссылка для шапки профиля' ?></h4>
        <p class="creator-account__state"><?= $lclang === 'ro'
            ? 'Adaugă linkul în descrierea profilului, sub un videoclip de recenzie sau într-o postare. Linkul duce la pagina principală a magazinului online VIZAJE NICA. Dacă cineva accesează linkul, prima sa comandă eligibilă din următoarele 7 zile îți poate fi atribuită, indiferent de pagina magazinului de pe care o plasează.'
            : 'Разместите ссылку в шапке профиля, в описании под видеообзором или в публикации. Она ведёт на главную страницу интернет-магазина VIZAJE NICA. Если покупатель перейдёт по ссылке, его первый заказ в течение 7 дней может засчитаться вам, даже если он оформит его с другой страницы магазина.' ?></p>
        <button class="creator-account__button" type="button" data-creator-create-global disabled><?= $lclang === 'ro' ? 'Creează linkul pentru bio' : 'Создать ссылку для шапки' ?></button>
        <a data-creator-global-url hidden target="_blank" rel="noopener noreferrer"></a>
        <button class="creator-account__text-button" type="button" data-creator-global-copy hidden><?= $lclang === 'ro' ? 'Copiază linkul' : 'Скопировать ссылку' ?></button>
        <p class="creator-account__state" data-creator-global-status role="status"></p>
    </section>
    <section class="creator-account__section" id="creator-links" aria-labelledby="creator-links-title">
        <div class="creator-account__section-heading">
            <h4 id="creator-links-title"><?= $lclang === 'ro' ? 'Linkurile mele' : 'Мои ссылки' ?></h4>
        </div>
        <p class="creator-account__state" data-creator-links-pane="loading"><?= $lclang === 'ro' ? 'Se încarcă linkurile…' : 'Загружаем ссылки…' ?></p>
        <p class="creator-account__state" data-creator-links-pane="empty" hidden><?= $lclang === 'ro' ? 'Nu ai creat încă linkuri.' : 'Вы ещё не создали ссылки.' ?></p>
        <p class="creator-account__state creator-account__state--error" data-creator-links-pane="error" role="alert" hidden><?= $lclang === 'ro' ? 'Linkurile nu sunt disponibile momentan.' : 'Ссылки сейчас недоступны.' ?></p>
        <div class="creator-account__links-list" data-creator-links-table hidden data-creator-links></div>
    </section>

    <section class="creator-account__section" aria-labelledby="creator-link-form-title">
        <div class="creator-account__section-heading"><h4 id="creator-link-form-title"><?= $lclang === 'ro' ? 'Creează un link nou' : 'Создать новую ссылку' ?></h4></div>
        <form class="creator-account__link-create" id="creator-link-form" data-creator-link-form data-create-url="/account/creator-link/create" data-csrf-token="<?= htmlspecialchars((string) ($creator_csrf_token ?? ''), ENT_QUOTES, 'UTF-8') ?>" data-locale="<?= htmlspecialchars($lclang === 'ro' ? 'ro' : 'ru', ENT_QUOTES, 'UTF-8') ?>">
            <div class="creator-account__form-grid">
                <label><?= $lclang === 'ro' ? 'Denumirea linkului · opțional' : 'Название ссылки · необязательно' ?><input type="text" maxlength="120" placeholder="<?= $lclang === 'ro' ? 'De exemplu, selecție de parfumuri' : 'Например, подборка ароматов' ?>" data-creator-link-title></label>
                <label><?= $lclang === 'ro' ? 'Link către pagină *' : 'Ссылка на страницу *' ?><input type="url" placeholder="https://vizaje-nica.com/<?= $lclang === 'ro' ? 'ro' : 'ru' ?>/…" required data-creator-link-target></label>
            </div>
            <button class="creator-account__button" type="submit" data-creator-link-submit disabled><?= $lclang === 'ro' ? 'Creează link' : 'Создать ссылку' ?></button>
            <p class="creator-account__state" data-creator-create-message role="status" aria-live="polite"></p>
        </form>
    </section>

    <section class="creator-account__section" id="creator-orders" aria-labelledby="creator-orders-title">
        <div class="creator-account__section-heading"><h4 id="creator-orders-title"><?= $lclang === 'ro' ? 'Comenzi recomandate' : 'Заказы по ссылкам и промокодам' ?></h4></div>
        <p class="creator-account__state"><?= $lclang === 'ro' ? 'Aici apar doar comenzile cu statutul „finished”. Comenzile create, neplătite sau anulate nu sunt incluse.' : 'Здесь отображаются только заказы со статусом «finished». Созданные, неоплаченные и отменённые заказы не учитываются.' ?></p>
        <?php if (empty($creator_referral_orders_available)) { ?>
            <p class="creator-account__state"><?= $lclang === 'ro' ? 'Istoricul comenzilor recomandate va fi disponibil după aplicarea patch-ului SQL.' : 'История заказов станет доступна после применения SQL patch.' ?></p>
        <?php } elseif (empty($creator_referral_orders)) { ?>
            <p class="creator-account__state"><?= $lclang === 'ro' ? 'Nu există încă comenzi recomandate finalizate.' : 'Завершённых заказов по вашим ссылкам пока нет.' ?></p>
        <?php } else { ?>
            <div class="creator-account__links-table-wrap creator-account__orders-wrap">
                <table class="creator-account__links-table creator-account__orders-table" role="table">
                    <thead role="rowgroup"><tr role="row">
                        <?php foreach ($creatorOrderLabels as $label) : ?>
                            <th scope="col" role="columnheader"><?= html_escape($label) ?></th>
                        <?php endforeach; ?>
                    </tr></thead>
                    <tbody role="rowgroup">
                        <?php foreach ($creator_referral_orders as $referralOrder) : ?>
                            <tr role="row">
                                <td role="cell">№<?= html_escape((string) $referralOrder['order_id']) ?><small class="creator-account__order-date"><?= html_escape((string) $referralOrder['updated']) ?></small></td>
                                <td role="cell"><?= html_escape((string) ($referralOrder['label'] ?: strtoupper($referralOrder['locale']))) ?></td>
                                <td role="cell"><span class="creator-account__order-label" aria-hidden="true"><?= html_escape($creatorOrderLabels[2]) ?></span><?= number_format((float) $referralOrder['total'], 2, ',', ' ') ?> MDL</td>
                                <td role="cell"><span class="creator-account__order-label" aria-hidden="true"><?= html_escape($creatorOrderLabels[3]) ?></span><?= number_format((float) $referralOrder['creator_commission_amount'], 2, ',', ' ') ?> MDL <small>(<?= number_format((float) $referralOrder['creator_commission_percent'], 2, ',', ' ') ?>%)</small></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
    </section>

    <section class="creator-account__section" id="creator-payouts" aria-labelledby="creator-payouts-title">
        <div class="creator-account__section-heading"><h4 id="creator-payouts-title"><?= $lclang === 'ro' ? 'Solicitări de plată' : 'Запросы на выплату' ?></h4></div>
        <?php
        $payoutMessages = array(
            'created' => $lclang === 'ro' ? 'Solicitarea a fost trimisă.' : 'Запрос отправлен.',
            'pending_exists' => $lclang === 'ro' ? 'Aveți deja o solicitare în curs.' : 'У вас уже есть запрос на рассмотрении.',
            'not_creator' => $lclang === 'ro' ? 'Accesul la programul creatorilor nu este activ.' : 'Доступ к программе креаторов не активен.',
            'unavailable' => $lclang === 'ro' ? 'Funcția nu este disponibilă momentan.' : 'Функция временно недоступна.',
            'error' => $lclang === 'ro' ? 'Nu am putut salva solicitarea. Încercați din nou.' : 'Не удалось сохранить запрос. Попробуйте ещё раз.',
            'invalid' => $lclang === 'ro' ? 'Verificați suma și comentariul.' : 'Проверьте сумму и комментарий.',
            'insufficient_balance' => $lclang === 'ro' ? 'Suma depășește soldul disponibil.' : 'Сумма превышает доступный баланс комиссии.',
        );
        $payoutNotice = $payoutMessages[$creator_payout_notice ?? ''] ?? '';
        if ($payoutNotice !== '') { ?><p class="creator-account__state" role="status"><?= htmlspecialchars($payoutNotice, ENT_QUOTES, 'UTF-8') ?></p><?php } ?>
        <?php if (empty($creator_payout_available)) { ?>
            <p class="creator-account__state"><?= $lclang === 'ro' ? 'Solicitările de plată nu sunt momentan disponibile.' : 'Запросы на выплату пока недоступны.' ?></p>
        <?php } else { ?>
            <?php $creatorPayoutBalance = round((float) ($creator_payout_available_balance ?? 0), 2); $creatorPayoutMaximum = number_format($creatorPayoutBalance, 2, '.', ''); ?>
            <div class="creator-account__payout-card">
            <div class="creator-account__payout-summary">
                <div><span><?= $lclang === 'ro' ? 'Sold disponibil pentru solicitare' : 'Доступно к выплате' ?></span><strong><?= number_format($creatorPayoutBalance, 2, ',', ' ') ?> MDL</strong></div>
            </div>
            <?php $payoutLabels = array('pending' => $lclang === 'ro' ? 'În examinare' : 'На рассмотрении', 'approved' => $lclang === 'ro' ? 'Aprobată' : 'Одобрена', 'rejected' => $lclang === 'ro' ? 'Respinsă' : 'Отклонена', 'paid' => $lclang === 'ro' ? 'Plătită' : 'Выплачено'); ?>
            <?php $hasPendingPayout = false; foreach (($creator_payout_requests ?? array()) as $payout) { if ($payout['status'] === 'pending') $hasPendingPayout = true; } ?>
            <?php if ($hasPendingPayout) { ?>
                <p class="creator-account__state creator-account__payout-pending" role="status"><?= $lclang === 'ro'
                    ? 'Aveți o solicitare de plată în așteptare. Puteți trimite o nouă solicitare după aprobarea celei active.'
                    : 'У вас есть запрос на выплату в ожидании. Новый запрос можно будет подать после одобрения текущего.' ?></p>
            <?php } elseif ($creatorPayoutBalance <= 0) { ?>
                <p class="creator-account__state"><?= $lclang === 'ro' ? 'Solicitările pentru plată vor fi disponibile după finalizarea comenzilor recomandate.' : 'Запросить выплату можно будет после завершения заказов по вашим ссылкам.' ?></p>
            <?php } else { ?>
                <button class="creator-account__button creator-payout__trigger" type="button" data-payout-open aria-haspopup="dialog"><?= $lclang === 'ro' ? 'Solicită plata' : 'Запросить выплату' ?></button>
                <dialog class="creator-payout" data-payout-dialog aria-labelledby="creator-payout-title">
                    <button class="creator-payout__handle" type="button" data-payout-close aria-label="<?= $lclang === 'ro' ? 'Închide' : 'Закрыть' ?>"></button>
                    <button class="creator-payout__close" type="button" data-payout-close aria-label="<?= $lclang === 'ro' ? 'Închide' : 'Закрыть' ?>"><img src="/app/img/account/creator-qr-close.svg" width="20" height="20" alt=""></button>
                    <form method="post" action="/creator-payouts/request" data-payout-form>
                        <h2 id="creator-payout-title" tabindex="-1"><?= $lclang === 'ro' ? 'Solicită plata' : 'Запросить выплату' ?></h2>
                        <input type="hidden" name="creator_payout_csrf" value="<?= html_escape((string) ($creator_payout_csrf ?? '')) ?>">
                        <div class="creator-payout__balance">
                            <span><?= $lclang === 'ro' ? 'Disponibil pentru plată' : 'Доступно к выплате' ?></span>
                            <strong><?= number_format($creatorPayoutBalance, 2, ',', ' ') ?> MDL</strong>
                        </div>
                        <fieldset class="creator-payout__modes" aria-label="<?= $lclang === 'ro' ? 'Suma plății' : 'Сумма выплаты' ?>">
                            <label>
                                <input type="radio" name="payout_mode" value="all" data-payout-mode checked>
                                <span><?= $lclang === 'ro' ? 'Toată suma' : 'Вся сумма' ?><small><?= number_format($creatorPayoutBalance, 2, ',', ' ') ?> MDL</small></span>
                            </label>
                            <label>
                                <input type="radio" name="payout_mode" value="custom" data-payout-mode>
                                <span><?= $lclang === 'ro' ? 'Alege suma' : 'Выбрать сумму самостоятельно' ?></span>
                            </label>
                        </fieldset>
                        <input type="hidden" name="amount_mdl" value="<?= html_escape($creatorPayoutMaximum) ?>" data-payout-amount>
                        <div class="creator-payout__custom" data-payout-slider hidden>
                            <output for="creator-payout-range" data-payout-selected><?= number_format($creatorPayoutBalance, 2, ',', ' ') ?> MDL</output>
                            <input id="creator-payout-range" type="range" min="0.01" max="<?= html_escape($creatorPayoutMaximum) ?>" value="<?= html_escape($creatorPayoutMaximum) ?>" step="0.01" aria-label="<?= $lclang === 'ro' ? 'Alege suma plății' : 'Выберите сумму выплаты' ?>" data-payout-range>
                            <div class="creator-payout__limits"><span>0,01 MDL</span><span><?= number_format($creatorPayoutBalance, 2, ',', ' ') ?> MDL</span></div>
                        </div>
                        <p class="creator-payout__note"><?= $lclang === 'ro' ? 'Plata se efectuează în data de 15 a lunii următoare solicitării, după procesarea de către contabilitate.' : 'Выплата производится 15-го числа месяца после месяца запроса, после обработки бухгалтерией.' ?></p>
                        <button class="creator-payout__submit" type="submit"><?= $lclang === 'ro' ? 'Solicită plata' : 'Запросить выплату' ?></button>
                    </form>
                </dialog>
            <?php } ?>
            <p class="creator-account__payout-note"><?= $lclang === 'ro' ? 'Plata se efectuează în data de 15 a lunii următoare solicitării, după procesarea de către contabilitate.' : 'Выплата производится 15-го числа месяца после месяца запроса, после обработки бухгалтерией.' ?></p>
            </div>
            <?php if (!empty($creator_payout_requests)) { ?>
                <div class="creator-account__payout-history">
                    <h5><?= $lclang === 'ro' ? 'Istoricul solicitărilor' : 'История запросов' ?></h5>
                    <div class="creator-account__links-table-wrap"><table class="creator-account__links-table"><thead><tr><th><?= $lclang === 'ro' ? 'Data' : 'Дата' ?></th><th><?= $lclang === 'ro' ? 'Sumă' : 'Сумма' ?></th><th><?= $lclang === 'ro' ? 'Data plății' : 'Дата выплаты' ?></th><th><?= $lclang === 'ro' ? 'Statut' : 'Статус' ?></th><th><?= $lclang === 'ro' ? 'Comentariu' : 'Комментарий' ?></th></tr></thead><tbody>
                    <?php foreach ($creator_payout_requests as $payout) { $payoutStatusClass = in_array($payout['status'], array('pending', 'approved', 'rejected', 'paid'), true) ? $payout['status'] : 'pending'; ?><tr><td><?= html_escape($payout['created_at']) ?></td><td><strong><?= number_format((float) $payout['amount_mdl'], 2, '.', ' ') ?> MDL</strong></td><td><?= html_escape((string) ($payout['expected_payment_date'] ?? '—')) ?></td><td><span class="creator-account__payout-status creator-account__payout-status--<?= $payoutStatusClass ?>"><?= html_escape($payoutLabels[$payout['status']] ?? $payout['status']) ?></span></td><td><?= nl2br(html_escape((string) ($payout['admin_comment'] ?: $payout['comment'] ?: '—'))) ?></td></tr><?php } ?>
                    </tbody></table></div>
                </div>
            <?php } ?>
        <?php } ?>
    </section>

    <section class="creator-account__section" aria-labelledby="creator-settings-title">
        <div class="creator-account__section-heading"><h4 id="creator-settings-title"><?= $lclang === 'ro' ? 'Preferințe' : 'Настройки' ?></h4></div>
        <div class="creator-account__settings" data-creator-preferences data-endpoint="/creator/preferences" data-persistent="<?= !empty($client_info->creator_preferences_supported) ? '1' : '0' ?>">
            <label class="creator-account__setting">
                <span class="creator-account__setting-copy"><strong><?= $lclang === 'ro' ? 'Afișează widgetul plutitor pentru linkuri' : 'Показывать плавающий виджет ссылки' ?></strong><small><?= $lclang === 'ro' ? 'Butonul apare pe paginile site-ului.' : 'Кнопка виджета будет видна на страницах сайта.' ?></small></span>
                <span class="creator-account__switch"><input type="checkbox" data-creator-preference-toggle data-setting="widget_enabled" <?= !empty($_SESSION['creator_widget_enabled']) ? 'checked' : '' ?>><span aria-hidden="true"></span></span>
            </label>
            <label class="creator-account__setting">
                <span class="creator-account__setting-copy"><strong><?= $lclang === 'ro' ? 'Modul de preț B2C' : 'Режим розничных цен B2C' ?></strong><small><?= $lclang === 'ro' ? 'Afișează prețurile pentru cumpărători.' : 'Показывает цены для обычных покупателей.' ?></small></span>
                <span class="creator-account__switch"><input type="checkbox" data-creator-preference-toggle data-setting="b2c_mode" aria-label="<?= $lclang === 'ro' ? 'Mod de preț B2C' : 'Режим розничных цен B2C' ?>" <?= !empty($_SESSION['creator_b2c_mode']) ? 'checked' : '' ?>><span aria-hidden="true"></span></span>
            </label>
            <p class="creator-account__settings-status" data-creator-preferences-status aria-live="polite"></p>
        </div>
        <?php if (empty($client_info->creator_preferences_supported)) { ?>
            <p class="creator-account__settings-note"><?= $lclang === 'ro'
                ? 'Setările se păstrează până la ieșirea din cont. După actualizarea bazei de date, vor fi salvate în profil.'
                : 'Пока настройки действуют до выхода из аккаунта. После обновления базы они будут сохраняться в профиле.' ?></p>
        <?php } ?>
    </section>

    <?php $this->load->view('partials/telegram-support', array('class' => 'vn-telegram-support--creator')); ?>
    <section class="creator-account__section creator-account__feedback" aria-labelledby="creator-feedback-title" hidden>
        <?php
        $creatorFeedbackNotices = array(
            'sent' => $lclang === 'ro' ? 'Mesajul a fost trimis. Echipa noastră vă va răspunde.' : 'Сообщение отправлено. Команда поддержки свяжется с вами.',
            'unavailable' => $lclang === 'ro' ? 'Formularul este temporar indisponibil.' : 'Форма временно недоступна. Сначала примените SQL-патч.',
            'invalid' => $lclang === 'ro' ? 'Alegeți subiectul și completați mesajul (maximum 4000 de caractere).' : 'Выберите тему и заполните сообщение (до 4000 символов).',
            'error' => $lclang === 'ro' ? 'Mesajul nu a putut fi trimis. Încercați din nou.' : 'Не удалось отправить сообщение. Попробуйте ещё раз.',
        );
        $creatorFeedbackNotice = $creatorFeedbackNotices[$creator_feedback_notice ?? ''] ?? '';
        ?>
        <div class="creator-account__section-heading"><h4 id="creator-feedback-title"><?= $lclang === 'ro' ? 'Contactați echipa noastră' : 'Связаться с командой' ?></h4></div>
        <p class="creator-account__state"><?= $lclang === 'ro' ? 'Aveți o întrebare despre linkuri, comenzi sau comisioane? Scrieți-ne.' : 'Есть вопрос по ссылкам, заказам или комиссии? Напишите нам.' ?></p>
        <?php if ($creatorFeedbackNotice !== '') { ?><p class="creator-account__state <?= ($creator_feedback_notice ?? '') === 'error' || ($creator_feedback_notice ?? '') === 'invalid' ? 'creator-account__state--error' : '' ?>" role="status"><?= htmlspecialchars($creatorFeedbackNotice, ENT_QUOTES, 'UTF-8') ?></p><?php } ?>
        <form class="creator-account__link-create creator-account__feedback-form" method="post" action="">
            <input type="hidden" name="creator_feedback_submit" value="1">
            <input type="hidden" name="creator_feedback_csrf" value="<?= htmlspecialchars((string) ($creator_feedback_csrf ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <div class="creator-account__form-grid">
                <label><?= $lclang === 'ro' ? 'Subiect' : 'Тема обращения' ?>
                    <select name="creator_feedback_type" required>
                        <option value=""><?= $lclang === 'ro' ? 'Alegeți subiectul' : 'Выберите тему' ?></option>
                        <option value="links"><?= $lclang === 'ro' ? 'Linkuri' : 'Ссылки' ?></option>
                        <option value="orders"><?= $lclang === 'ro' ? 'Comenzi' : 'Заказы' ?></option>
                        <option value="commission"><?= $lclang === 'ro' ? 'Comision' : 'Комиссия' ?></option>
                        <option value="payout"><?= $lclang === 'ro' ? 'Plăți' : 'Выплаты' ?></option>
                        <option value="account"><?= $lclang === 'ro' ? 'Contul creatorului' : 'Кабинет креатора' ?></option>
                        <option value="other"><?= $lclang === 'ro' ? 'Altă întrebare' : 'Другой вопрос' ?></option>
                    </select>
                </label>
                <label><?= $lclang === 'ro' ? 'Mesaj' : 'Сообщение' ?><textarea name="creator_feedback_message" rows="4" maxlength="4000" required></textarea></label>
            </div>
            <button class="creator-account__button" type="submit"><?= $lclang === 'ro' ? 'Trimite mesajul' : 'Отправить сообщение' ?></button>
        </form>
    </section>
</div>
