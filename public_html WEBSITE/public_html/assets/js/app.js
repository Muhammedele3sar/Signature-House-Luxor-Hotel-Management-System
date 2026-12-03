document.addEventListener("DOMContentLoaded",function(){const e=document.querySelector(".menu-toggle"),t=document.querySelector(".main-nav");e&&t&&e.addEventListener("click",()=>t.classList.toggle("show"));document.querySelectorAll(".alert.success, .alert.error").forEach(e=>{((e,t="success")=>{e&&"undefined"!=typeof Swal&&Swal.fire({toast:!0,position:"top-end",icon:t,title:e,showConfirmButton:!1,timer:3500,timerProgressBar:!0})})(e.textContent.trim(),e.classList.contains("error")?"error":"success"),e.style.display="none"}),document.querySelectorAll(".faq-question").forEach(e=>{e.addEventListener("click",()=>{e.closest(".faq-item").classList.toggle("open")})}),"undefined"!=typeof flatpickr&&flatpickr(".js-date-picker",{dateFormat:"Y-m-d",minDate:"today",disableMobile:!0}),document.querySelectorAll("[data-stepper]").forEach(e=>{const t=e.querySelector("input");e.querySelectorAll("[data-step]").forEach(e=>{e.addEventListener("click",()=>{const n=Number(t.getAttribute("min")||0),r=Number(e.dataset.step||0),o=Math.max(n,Number(t.value||0)+r);t.value=o,t.dispatchEvent(new Event("input",{bubbles:!0}))})})});const n=Array.from(document.querySelectorAll(".js-lightbox, .js-lightbox-image"));if(n.length>0){const c=document.createElement("div");c.className="lightbox",c.innerHTML='\n            <button class="lightbox-close" type="button" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>\n            <button class="lightbox-prev" type="button" aria-label="Previous image"><i class="fa-solid fa-chevron-left"></i></button>\n            <img src="" alt="Preview">\n            <button class="lightbox-next" type="button" aria-label="Next image"><i class="fa-solid fa-chevron-right"></i></button>\n            <span class="lightbox-counter"></span>\n        ',document.body.appendChild(c);const u=c.querySelector("img"),d=c.querySelector(".lightbox-close"),m=c.querySelector(".lightbox-prev"),b=c.querySelector(".lightbox-next"),g=c.querySelector(".lightbox-counter");let f=[],y=0;function r(){const e=f[y];if(!e)return;u.src=e.src,u.alt=e.alt||"Preview",g.textContent=y+1+" / "+f.length;const t=f.length>1;m.style.display=t?"grid":"none",b.style.display=t?"grid":"none",g.style.display=t?"inline-flex":"none"}function o(e){f=function(e){const t=e.dataset.gallery;return(t?n.filter(e=>e.dataset.gallery===t):n).map(e=>{const t="img"===e.tagName.toLowerCase()?e:e.querySelector("img");return{link:e,src:e.getAttribute("href")||e.getAttribute("src")||(t?t.getAttribute("src"):""),alt:t?t.getAttribute("alt"):"Preview"}}).filter(e=>e.src)}(e),y=Math.max(0,f.findIndex(t=>t.link===e)),r(),c.classList.add("show"),document.body.style.overflow="hidden"}function a(){c.classList.remove("show"),u.src="",document.body.style.overflow=""}function l(e){f.length&&(y=(y+e+f.length)%f.length,r())}n.forEach(e=>{e.addEventListener("click",t=>{t.preventDefault(),o(e)})}),d.addEventListener("click",a),m.addEventListener("click",()=>l(-1)),b.addEventListener("click",()=>l(1)),c.addEventListener("click",e=>{e.target===c&&a()}),document.addEventListener("keydown",e=>{c.classList.contains("show")&&("Escape"===e.key&&a(),"ArrowLeft"===e.key&&l(-1),"ArrowRight"===e.key&&l(1))})}const i=document.querySelector("[data-booking-form]");if(i){const h=Number(i.dataset.price||0),v=Number(i.dataset.baseAdults||1),p=Number(i.dataset.extraAdult||0),x=Number(i.dataset.childPrice||0),q=Number(i.dataset.infantPrice||0),S=document.querySelector("[data-booking-total]");function s(){const e=i.querySelector('[name="check_in"]').value,t=i.querySelector('[name="check_out"]').value,n=Number(i.querySelector('[name="adults"]').value||0),r=Number(i.querySelector('[name="children"]').value||0),o=Number(i.querySelector('[name="infants"]').value||0);if(!(e&&t&&h&&S))return;const a=new Date(e+"T00:00:00"),l=new Date(t+"T00:00:00"),s=Math.round((l-a)/864e5);if(s<=0)return void(S.textContent="Choose valid dates");const c=Math.max(0,n-v),u=(h+c*p+r*x+o*q)*s;S.textContent="$"+u.toFixed(2)+" / "+s+" night"+(s>1?"s":"")}i.addEventListener("input",s),i.addEventListener("change",s),s()}});

/* Dark / Light Mode & 5-Language Switcher Controls */
document.addEventListener("DOMContentLoaded", function() {
    const themeBtn = document.getElementById("themeToggleBtn");
    if (themeBtn) {
        themeBtn.addEventListener("click", function() {
            const isDark = document.documentElement.classList.toggle("dark");
            try {
                localStorage.setItem("sh_theme", isDark ? "dark" : "light");
            } catch(e) {}
        });
    }

    const langBtn = document.getElementById("langDropdownBtn");
    const langDrop = document.getElementById("langDropdown");
    if (langBtn && langDrop) {
        langBtn.addEventListener("click", function(e) {
            e.stopPropagation();
            const isOpen = langDrop.classList.toggle("is-open");
            langBtn.setAttribute("aria-expanded", isOpen ? "true" : "false");
        });
        document.addEventListener("click", function(e) {
            if (!langDrop.contains(e.target)) {
                langDrop.classList.remove("is-open");
                langBtn.setAttribute("aria-expanded", "false");
            }
        });
    }
});