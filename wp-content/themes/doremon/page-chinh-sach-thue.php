<?php
/**
 * Template Name: Chính sách thuê
 * Template Post Type: page
 */

get_header();
?>

<style>

/* =========================================================
   THUÊ CẢ THẾ GIỚI — CHÍNH SÁCH THUÊ
========================================================= */

.policy-page {
    --lime: #b7ff2a;
    --bg: #07090a;
    --bg-soft: #0c0f10;
    --border: rgba(255,255,255,.09);
    --text: #f2f3f3;
    --muted: #8d9297;

    background:
        radial-gradient(
            circle at 75% 10%,
            rgba(183,255,42,.055),
            transparent 28%
        ),
        radial-gradient(
            circle at 15% 40%,
            rgba(100,80,255,.035),
            transparent 25%
        ),
        var(--bg);

    color: var(--text);

    min-height: 100vh;

    padding: 150px 0 100px;

    overflow: hidden;
}


/* =========================================================
   CONTAINER
========================================================= */

.policy-container {
    width: min(1120px, calc(100% - 40px));
    margin: 0 auto;
}


/* =========================================================
   HERO
========================================================= */

.policy-hero {
    max-width: 850px;

    margin-bottom: 110px;
}

.policy-eyebrow {
    display: flex;
    align-items: center;
    gap: 10px;

    margin-bottom: 25px;

    color: var(--muted);

    font-size: 11px;
    font-weight: 700;

    letter-spacing: .2em;
    text-transform: uppercase;
}

.policy-eyebrow-dot {
    width: 7px;
    height: 7px;

    border-radius: 50%;

    background: var(--lime);

    box-shadow:
        0 0 14px rgba(183,255,42,.7);
}

.policy-hero h1 {
    margin: 0;

    font-size: clamp(58px, 8vw, 105px);

    line-height: .92;

    letter-spacing: -.065em;

    font-weight: 750;

    color: #f4f4f4;
}

.policy-hero h1 span {
    color: #696e73;
}

.policy-intro {
    max-width: 650px;

    margin-top: 35px;

    color: #8e9398;

    font-size: 17px;

    line-height: 1.75;
}


/* =========================================================
   META
========================================================= */

.policy-meta {
    display: flex;
    align-items: center;
    gap: 12px;

    margin-top: 28px;

    color: #5e6368;

    font-size: 11px;

    letter-spacing: .08em;
    text-transform: uppercase;
}

.policy-meta-line {
    width: 45px;
    height: 1px;

    background: #3a3e41;
}


/* =========================================================
   POLICY GRID
========================================================= */

.policy-grid {
    display: grid;

    grid-template-columns: 170px 1fr;

    border-top: 1px solid var(--border);
}


/* =========================================================
   SECTION
========================================================= */

.policy-section {
    display: grid;

    grid-template-columns: 170px 1fr;

    grid-column: 1 / -1;

    border-bottom: 1px solid var(--border);

    transition:
        background .35s ease;
}

.policy-section:hover {
    background: rgba(255,255,255,.018);
}


/* NUMBER */

.policy-number {
    padding: 42px 25px 42px 0;

    color: #555b60;

    font-size: 12px;
    font-weight: 700;

    letter-spacing: .15em;
}


/* CONTENT */

.policy-content {
    padding: 42px 0 48px 35px;

    border-left: 1px solid var(--border);
}

.policy-content h2 {
    margin: 0 0 18px;

    color: #f1f2f2;

    font-size: 25px;

    letter-spacing: -.025em;
}

.policy-content p {
    max-width: 760px;

    margin: 0 0 15px;

    color: #8d9297;

    font-size: 14px;

    line-height: 1.8;
}

.policy-content p:last-child {
    margin-bottom: 0;
}


/* =========================================================
   HIGHLIGHT BOX
========================================================= */

.policy-note {
    display: flex;

    gap: 16px;

    max-width: 760px;

    margin-top: 25px;

    padding: 20px 22px;

    background: rgba(183,255,42,.035);

    border: 1px solid rgba(183,255,42,.12);

    border-radius: 8px;
}

.policy-note-icon {
    color: var(--lime);

    font-size: 15px;
}

.policy-note p {
    margin: 0;

    color: #a5aaae;

    font-size: 13px;
}


/* =========================================================
   LIST
========================================================= */

.policy-list {
    max-width: 760px;

    margin: 20px 0 0;
    padding: 0;

    list-style: none;
}

.policy-list li {
    position: relative;

    padding: 10px 0 10px 22px;

    color: #8d9297;

    font-size: 14px;

    line-height: 1.6;

    border-bottom: 1px solid rgba(255,255,255,.045);
}

.policy-list li:last-child {
    border-bottom: 0;
}

.policy-list li::before {
    content: "";

    position: absolute;

    left: 0;
    top: 20px;

    width: 5px;
    height: 5px;

    background: var(--lime);

    border-radius: 50%;
}


/* =========================================================
   FAQ
========================================================= */

.faq-area {
    margin-top: 125px;
}

.faq-header {
    display: flex;

    justify-content: space-between;
    align-items: end;

    gap: 40px;

    margin-bottom: 45px;
}

.faq-label {
    color: var(--lime);

    font-size: 10px;
    font-weight: 700;

    letter-spacing: .18em;
    text-transform: uppercase;
}

.faq-header h2 {
    margin: 12px 0 0;

    font-size: clamp(38px, 5vw, 65px);

    line-height: .95;

    letter-spacing: -.055em;

    color: #f1f1f1;
}

.faq-description {
    max-width: 330px;

    margin: 0;

    color: #777d82;

    font-size: 13px;

    line-height: 1.7;
}


/* FAQ ITEMS */

.faq-list {
    border-top: 1px solid var(--border);
}

.faq-item {
    border-bottom: 1px solid var(--border);
}

.faq-question {
    width: 100%;

    display: flex;

    align-items: center;
    justify-content: space-between;

    gap: 25px;

    padding: 25px 0;

    background: none;
    border: 0;

    color: #dfe1e2;

    font-family: inherit;

    font-size: 15px;
    font-weight: 600;

    text-align: left;

    cursor: pointer;

    transition: color .25s ease;
}

.faq-question:hover {
    color: var(--lime);
}

.faq-plus {
    flex-shrink: 0;

    width: 32px;
    height: 32px;

    display: flex;

    align-items: center;
    justify-content: center;

    border: 1px solid rgba(255,255,255,.12);

    border-radius: 50%;

    color: #777d82;

    font-size: 18px;
    font-weight: 300;

    transition:
        transform .35s ease,
        color .35s ease,
        border-color .35s ease;
}

.faq-answer {
    max-width: 720px;

    max-height: 0;

    overflow: hidden;

    color: #777d82;

    font-size: 13px;

    line-height: 1.8;

    transition:
        max-height .4s ease,
        padding .4s ease;
}

.faq-item.active .faq-answer {
    max-height: 300px;

    padding-bottom: 25px;
}

.faq-item.active .faq-plus {
    transform: rotate(45deg);

    color: var(--lime);

    border-color: rgba(183,255,42,.4);
}


/* =========================================================
   CONTACT CTA
========================================================= */

.policy-cta {
    position: relative;

    margin-top: 130px;

    padding: 75px 70px;

    overflow: hidden;

    background:
        linear-gradient(
            120deg,
            #101415,
            #090b0c
        );

    border: 1px solid var(--border);

    border-radius: 12px;
}

.policy-cta::before {
    content: "";

    position: absolute;

    width: 280px;
    height: 280px;

    right: -100px;
    top: -120px;

    border-radius: 50%;

    background: var(--lime);

    opacity: .07;

    filter: blur(20px);
}

.policy-cta-small {
    position: relative;

    color: var(--lime);

    font-size: 10px;
    font-weight: 700;

    letter-spacing: .18em;
    text-transform: uppercase;
}

.policy-cta h2 {
    position: relative;

    max-width: 700px;

    margin: 15px 0 18px;

    color: #f2f2f2;

    font-size: clamp(38px, 5vw, 65px);

    line-height: .98;

    letter-spacing: -.055em;
}

.policy-cta p {
    position: relative;

    max-width: 560px;

    margin: 0 0 30px;

    color: #777d82;

    font-size: 14px;

    line-height: 1.7;
}


/* BUTTON */

.policy-button {
    position: relative;

    display: inline-flex;

    align-items: center;

    gap: 30px;

    padding: 15px 20px;

    background: var(--lime);

    color: #090b0b;

    font-size: 12px;
    font-weight: 800;

    text-decoration: none;

    border-radius: 4px;

    transition:
        transform .3s ease,
        box-shadow .3s ease;
}

.policy-button span {
    font-size: 18px;

    transition: transform .3s ease;
}

.policy-button:hover {
    transform: translateY(-3px);

    box-shadow:
        0 12px 30px rgba(183,255,42,.15);
}

.policy-button:hover span {
    transform: translate(4px, -4px);
}


/* =========================================================
   MOBILE
========================================================= */

@media (max-width: 800px) {

    .policy-page {
        padding-top: 110px;
    }

    .policy-hero {
        margin-bottom: 70px;
    }

    .policy-grid {
        display: block;
    }

    .policy-section {
        display: block;
    }

    .policy-number {
        padding: 28px 0 0;
    }

    .policy-content {
        padding: 15px 0 35px;

        border-left: 0;
    }

    .faq-header {
        display: block;
    }

    .faq-description {
        margin-top: 20px;
    }

    .policy-cta {
        padding: 45px 30px;
    }

}

@media (max-width: 500px) {

    .policy-container {
        width: min(100% - 28px, 1120px);
    }

    .policy-hero h1 {
        font-size: 55px;
    }

    .policy-intro {
        font-size: 15px;
    }

    .policy-cta {
        padding: 40px 24px;
    }

}

</style>


<main class="policy-page">

    <div class="policy-container">

        <!-- =================================================
             HERO
        ================================================== -->

        <section class="policy-hero">

            <div class="policy-eyebrow">
                <span class="policy-eyebrow-dot"></span>
                RENTAL POLICY
            </div>

            <h1>
                Chính sách<br>
                <span>thuê.</span>
            </h1>

            <p class="policy-intro">
                Mọi trải nghiệm đều bắt đầu bằng sự rõ ràng.
                Dưới đây là những quy định cơ bản giúp quá trình
                thuê tại <strong>Thuê Cả Thế Giới</strong> trở nên
                đơn giản, minh bạch và thuận tiện.
            </p>

            <div class="policy-meta">
                <span class="policy-meta-line"></span>
                CẬP NHẬT 2026
            </div>

        </section>


        <!-- =================================================
             POLICY CONTENT
        ================================================== -->

        <div class="policy-grid">


            <!-- 01 -->

            <section class="policy-section">

                <div class="policy-number">
                    01 / GENERAL
                </div>

                <div class="policy-content">

                    <h2>Quy định chung</h2>

                    <p>
                        Khi sử dụng dịch vụ của Thuê Cả Thế Giới,
                        khách hàng cần cung cấp thông tin chính xác
                        và tuân thủ các quy định liên quan đến sản phẩm
                        được thuê.
                    </p>

                    <p>
                        Mỗi sản phẩm có thể có thời gian thuê,
                        mức giá và điều kiện sử dụng khác nhau.
                        Vui lòng đọc thông tin sản phẩm trước khi
                        xác nhận thuê.
                    </p>

                    <div class="policy-note">
                        <span class="policy-note-icon">✦</span>

                        <p>
                            Việc xác nhận đơn thuê đồng nghĩa với việc
                            bạn đã đọc và đồng ý với các điều kiện
                            áp dụng cho sản phẩm đó.
                        </p>
                    </div>

                </div>

            </section>


            <!-- 02 -->

            <section class="policy-section">

                <div class="policy-number">
                    02 / RENTAL
                </div>

                <div class="policy-content">

                    <h2>Thời gian thuê</h2>

                    <p>
                        Thời gian thuê được tính theo khoảng thời gian
                        được hiển thị trên từng sản phẩm.
                    </p>

                    <ul class="policy-list">

                        <li>
                            Kiểm tra thời gian thuê trước khi đặt.
                        </li>

                        <li>
                            Sản phẩm cần được trả lại đúng thời hạn.
                        </li>

                        <li>
                            Trường hợp muốn gia hạn, vui lòng liên hệ
                            trước khi thời gian thuê kết thúc.
                        </li>

                    </ul>

                </div>

            </section>


            <!-- 03 -->

            <section class="policy-section">

                <div class="policy-number">
                    03 / PAYMENT
                </div>

                <div class="policy-content">

                    <h2>Thanh toán</h2>

                    <p>
                        Giá thuê được hiển thị công khai trên trang
                        thông tin của từng sản phẩm.
                    </p>

                    <p>
                        Khách hàng cần hoàn tất thanh toán theo phương
                        thức được hỗ trợ trước khi đơn thuê được xác nhận.
                    </p>

                    <div class="policy-note">
                        <span class="policy-note-icon">✦</span>

                        <p>
                            Các khoản phí phát sinh nếu có sẽ được
                            thông báo rõ ràng trước khi xác nhận.
                        </p>
                    </div>

                </div>

            </section>


            <!-- 04 -->

            <section class="policy-section">

                <div class="policy-number">
                    04 / RETURN
                </div>

                <div class="policy-content">

                    <h2>Hủy & hoàn trả</h2>

                    <p>
                        Nếu bạn cần hủy đơn thuê, hãy liên hệ với chúng tôi
                        càng sớm càng tốt để được hỗ trợ.
                    </p>

                    <p>
                        Việc hoàn tiền hoặc thay đổi đơn thuê sẽ phụ thuộc
                        vào tình trạng đơn hàng và chính sách của từng
                        sản phẩm.
                    </p>

                </div>

            </section>


            <!-- 05 -->

            <section class="policy-section">

                <div class="policy-number">
                    05 / PRODUCT
                </div>

                <div class="policy-content">

                    <h2>Tình trạng sản phẩm</h2>

                    <p>
                        Người thuê có trách nhiệm sử dụng sản phẩm đúng
                        mục đích và bảo quản sản phẩm trong suốt thời gian thuê.
                    </p>

                    <p>
                        Đối với quần áo, khách hàng nên giữ sản phẩm sạch
                        và tránh các tác động có thể gây hư hỏng.
                    </p>

                    <p>
                        Đối với game hoặc sản phẩm kỹ thuật số,
                        không được sử dụng cho các mục đích trái với
                        điều kiện cung cấp của sản phẩm.
                    </p>

                </div>

            </section>


        </div>


        <!-- =================================================
             FAQ
        ================================================== -->

        <section class="faq-area" id="faq">

            <div class="faq-header">

                <div>

                    <div class="faq-label">
                        QUESTIONS / ANSWERS
                    </div>

                    <h2>
                        Bạn hỏi.<br>
                        Chúng tôi trả lời.
                    </h2>

                </div>

                <p class="faq-description">
                    Một vài câu hỏi thường gặp khi thuê sản phẩm
                    tại Thuê Cả Thế Giới.
                </p>

            </div>


            <div class="faq-list">


                <!-- FAQ 01 -->

                <div class="faq-item">

                    <button class="faq-question" type="button">

                        <span>
                            Tôi có thể thuê sản phẩm trong bao lâu?
                        </span>

                        <span class="faq-plus">
                            +
                        </span>

                    </button>

                    <div class="faq-answer">

                        Thời gian thuê phụ thuộc vào từng sản phẩm.
                        Bạn có thể xem thời gian thuê cụ thể trên
                        trang thông tin của sản phẩm trước khi đặt.

                    </div>

                </div>


                <!-- FAQ 02 -->

                <div class="faq-item">

                    <button class="faq-question" type="button">

                        <span>
                            Tôi có thể gia hạn thời gian thuê không?
                        </span>

                        <span class="faq-plus">
                            +
                        </span>

                    </button>

                    <div class="faq-answer">

                        Có thể. Bạn nên liên hệ với chúng tôi trước
                        khi thời gian thuê kết thúc để kiểm tra khả
                        năng gia hạn của sản phẩm.

                    </div>

                </div>


                <!-- FAQ 03 -->

                <div class="faq-item">

                    <button class="faq-question" type="button">

                        <span>
                            Nếu tôi muốn hủy đơn thì sao?
                        </span>

                        <span class="faq-plus">
                            +
                        </span>

                    </button>

                    <div class="faq-answer">

                        Hãy liên hệ với chúng tôi càng sớm càng tốt.
                        Tình trạng hoàn tiền hoặc thay đổi đơn sẽ được
                        xử lý dựa trên tình trạng thực tế của đơn thuê.

                    </div>

                </div>


                <!-- FAQ 04 -->

                <div class="faq-item">

                    <button class="faq-question" type="button">

                        <span>
                            Tôi cần hỗ trợ về đơn thuê thì liên hệ ở đâu?
                        </span>

                        <span class="faq-plus">
                            +
                        </span>

                    </button>

                    <div class="faq-answer">

                        Bạn có thể sử dụng trang Liên hệ của Thuê Cả
                        Thế Giới để gửi yêu cầu. Chúng tôi sẽ hỗ trợ
                        bạn về đơn thuê, sản phẩm và các vấn đề liên quan.

                    </div>

                </div>


            </div>

        </section>


        <!-- =================================================
             CONTACT CTA
        ================================================== -->

        <section class="policy-cta">

            <div class="policy-cta-small">
                NEED HELP?
            </div>

            <h2>
                Vẫn còn điều gì<br>
                chưa rõ?
            </h2>

            <p>
                Đừng ngại liên hệ với chúng tôi.
                Nếu bạn có câu hỏi về sản phẩm, đơn thuê
                hoặc chính sách, chúng tôi luôn sẵn sàng hỗ trợ.
            </p>

            <a
                class="policy-button"
                href="<?php echo esc_url( doremon_support_page_url() ); ?>"
            >
                LIÊN HỆ VỚI CHÚNG TÔI

                <span>↗</span>

            </a>

        </section>


    </div>

</main>


<script>

document.addEventListener("DOMContentLoaded", function () {

    const faqQuestions =
        document.querySelectorAll(".faq-question");

    faqQuestions.forEach(function (question) {

        question.addEventListener("click", function () {

            const item =
                question.closest(".faq-item");

            const isActive =
                item.classList.contains("active");


            // Đóng tất cả FAQ khác

            document
                .querySelectorAll(".faq-item")
                .forEach(function (otherItem) {

                    otherItem.classList.remove("active");

                });


            // Nếu item chưa mở thì mở nó

            if (!isActive) {

                item.classList.add("active");

            }

        });

    });

});

</script>


<?php get_footer(); ?>