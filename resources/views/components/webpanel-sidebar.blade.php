@props([
    'statusAlert' => 0,
    'statusWaiting' => 0,
    'statusRegistration' => 0,
    'statusUpdated' => 0,
])

@php
    // สีอักษร/ไอคอน (เหมือนเมนูหน้าหลัก)
    $menuText  = 'text-gray-300/90';
    // hover (เหมือนเมนูหน้าหลัก)
    $menuHover = 'hover:bg-orange-800/70';
    // พื้นหลัง dropdown ตอนเปิด (เหมือนเมนูแอดมิน)
    $openBg    = 'bg-gray-800/90 rounded-lg';

    // สีอักษรของ <a> ต้องใช้ ! เพราะ Bootstrap (a { color }) ชนะ Tailwind v4 (cascade layers) -> ไม่งั้นเป็นสีน้ำเงิน
    $linkText  = '!text-gray-300/90';

    // class ที่ใช้ซ้ำ
    $topLink   = "flex items-center gap-3 px-3 py-2 rounded-lg {$menuHover} {$linkText} !no-underline";
    $topButton = "flex items-center w-full gap-3 px-3 py-2 !rounded-lg {$menuHover}";
    // เมนูย่อย: ย่อหน้าด้วย padding ของลิงก์เอง (pl-11) เพื่อให้ hover เต็มช่อง
    $subLink   = "block w-full !pl-11 pr-3 py-2 {$menuHover} rounded-lg {$linkText} !no-underline";
    $subLinkFlex = "flex w-full justify-between !pl-11 pr-3 py-2 {$menuHover} rounded-lg {$linkText} !no-underline";
    // !pl-0 !mb-0: ล้าง padding-left/margin ของ <ul> จาก Bootstrap
    $submenu   = 'mt-1 !pl-0 !mb-0 space-y-1 text-start overflow-hidden transition-all duration-300';
@endphp
<div
    x-data="{
        sidebarOpen: false,
        admin: false,
        store: false,
        report: false,
        product: false,
        alert: false,
        promotion: false,
        ordering: false
    }"
>

    {{-- ========== TOPBAR (Mobile) ========== --}}
    <header
        class="fixed top-0 left-0 right-0 z-40 h-14
               flex items-center justify-between
               bg-slate-900 text-white px-4 sm:hidden"
    >
        <button
            @click="sidebarOpen = true"
            class="p-2 rounded-lg hover:bg-slate-700"
        >
            <i class="fa-solid fa-bars"></i>
        </button>

        <span class="font-semibold">cms.vmdrug</span>

        <div class="flex items-center gap-2">
            {{ $profile ?? '' }}
        </div>
    </header>

    {{-- Overlay (mobile) --}}
    <div
        x-show="sidebarOpen"
        @click="sidebarOpen = false"
        class="fixed inset-0 bg-black/50 z-40 sm:hidden"
        x-transition
    ></div>

    {{-- ========== SIDEBAR ========== --}}
    <aside
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        class="fixed top-0 left-0 z-50 w-64 h-screen
               bg-slate-900 text-white
               transform transition-transform
               sm:translate-x-0 sm:z-30
               flex flex-col"
    >

        {{-- Header (desktop) --}}
        <div class="hidden sm:flex px-4 py-4 border-b border-slate-700 items-center gap-3 bg-slate-800">
            <img src="/logo.png" class="h-9 object-contain mx-8" alt="logo">
        </div>

        {{-- Menu --}}
        <div class="flex-1 overflow-y-auto sidebar-scroll [scrollbar-gutter:stable]">
            <nav class="mx-auto text-sm text-center">
                <ul class="space-y-1 p-2 !text-base">

                    {{-- Dashboard --}}
                    <li>
                        <a href="/webpanel" class="{{ $topLink }}">
                            <i class="fa-solid fa-tv {{ $menuText }}"></i>
                            <span class="{{ $menuText }}">หน้าหลัก</span>
                        </a>
                    </li>
                    <hr class="mt-2 mb-2">

                    {{-- Admin --}}
                    <li x-data="{ admin: false }" :class="{ '{{ $openBg }}': admin }">
                        <button @click="admin = !admin" class="{{ $topButton }}">
                            <i class="fa-solid fa-user-shield {{ $menuText }}"></i>
                            <span class="flex-1 text-left {{ $menuText }}">แอดมิน</span>
                            <i class="fa-solid text-xs transition-transform duration-300 {{ $menuText }}"
                            :class="admin ? 'fa-minus rotate-180' : 'fa-plus'"></i>
                        </button>

                        <ul
                            x-ref="adminMenu"
                            class="{{ $submenu }}"
                            :style="admin
                                ? 'max-height:' + $refs.adminMenu.scrollHeight + 'px'
                                : 'max-height:0px'"
                        >
                            <li>
                                <a href="/webpanel/admin" class="{{ $subLink }}">
                                    <span>ทั้งหมด</span>
                                </a>
                            </li>
                            <li>
                                <a href="/webpanel/active-user" class="{{ $subLink }}">
                                    <span>สถานะการออนไลน์</span>
                                </a>
                            </li>
                            <li>
                                <a href="/webpanel/sale" class="{{ $subLinkFlex }}">
                                    <span>เขตการขาย</span>
                                    <span class="text-xs bg-blue-600 text-white p-2 rounded-full">sale</span>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <hr class="mt-2 mb-2">

                    {{-- Store --}}
                    <li x-data="{ store: false }" :class="{ '{{ $openBg }}': store }">
                        <button @click="store = !store" class="{{ $topButton }}">
                            <i class="fa-solid fa-store {{ $menuText }}"></i>
                            <span class="flex-1 text-left {{ $menuText }}">ร้านค้า</span>
                            <i class="fa-solid text-xs transition-transform duration-300 {{ $menuText }}"
                            :class="store ? 'fa-minus rotate-180' : 'fa-plus'"></i>
                        </button>

                        <ul
                            x-ref="storeMenu"
                            class="{{ $submenu }}"
                            :style="store
                                ? 'max-height:' + $refs.storeMenu.scrollHeight + 'px'
                                : 'max-height:0px'"
                        >
                            <li>
                                <a href="/webpanel/customer" class="{{ $subLink }}">
                                    <span>ทั้งหมด</span>
                                </a>
                            </li>
                            <li>
                                <a href="/webpanel/check-updated" class="{{ $subLink }}">
                                    <span>ตรวจสอบใบอนุญาต</span>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <hr class="mt-2 mb-2">

                    {{-- Report --}}
                    <li x-data="{ report: false }" :class="{ '{{ $openBg }}': report }">
                        <button @click="report = !report" class="{{ $topButton }}">
                            <i class="fa-solid fa-chart-column text-yellow-300 {{ $menuText }}"></i>
                            <span class="flex-1 text-left {{ $menuText }}">รายงาน</span>
                            <i class="fa-solid text-xs transition-transform duration-300 {{ $menuText }}"
                            :class="report ? 'fa-minus rotate-180' : 'fa-plus'"></i>
                        </button>

                        <ul
                            x-ref="reportMenu"
                            class="{{ $submenu }}"
                            :style="report
                                ? 'max-height:' + $refs.reportMenu.scrollHeight + 'px'
                                : 'max-height:0px'"
                        >
                            <li>
                                <a href="/webpanel/report/seller" class="{{ $subLink }}">
                                    การขายสินค้า
                                </a>
                            </li>
                            <li>
                                <a href="/webpanel/report/fdareporter" class="{{ $subLink }}">
                                    แบบ ข.ย.13
                                </a>
                            </li>
                            <li>
                                <a href="/webpanel/report/product" class="{{ $subLink }}">
                                    สินค้าขายดี
                                </a>
                            </li>
                            <li>
                                <a href="/webpanel/report/product/deadstock" class="{{ $subLink }}">
                                    สินค้าไม่เคลื่อนไหว
                                </a>
                            </li>
                        </ul>
                    </li>
                    <hr class="mt-2 mb-2">

                    {{-- Product --}}
                    <li x-data="{ product: false }" :class="{ '{{ $openBg }}': product }">
                        <button @click="product = !product" class="{{ $topButton }}">
                            <i class="fa-solid fa-folder-open {{ $menuText }}"></i>
                            <span class="flex-1 text-left {{ $menuText }}">สินค้า</span>
                            <i class="fa-solid text-xs transition-transform duration-300 {{ $menuText }}"
                            :class="product ? 'fa-minus rotate-180' : 'fa-plus'"></i>
                        </button>

                        <ul
                            x-ref="productMenu"
                            class="{{ $submenu }}"
                            :style="product
                                ? 'max-height:' + $refs.productMenu.scrollHeight + 'px'
                                : 'max-height:0px'"
                        >
                            <li>
                                <a href="/webpanel/product" class="{{ $subLink }}">
                                    สินค้าของเรา
                                </a>
                            </li>
                            <li>
                                <a href="/webpanel/product-type" class="{{ $subLink }}">
                                    แบบอนุญาตขายยา
                                </a>
                            </li>
                            <li>
                                <a href="/webpanel/product/limited-sales" class="{{ $subLink }}">
                                    สินค้าจำกัดการขาย
                                </a>
                            </li>
                            <li>
                                <a href="/webpanel/status-type" class="{{ $subLink }}">
                                    สถานะการใช้งาน
                                </a>
                            </li>
                        </ul>
                    </li>
                    <hr class="mt-2 mb-2">

                    {{-- Promotion (ปิดไว้) --}}
                    {{--
                    <li x-data="{ promotion: false }" :class="{ '{{ $openBg }}': promotion }">
                        <button @click="promotion = !promotion" class="{{ $topButton }}">
                            <i class="fa-solid fa-percent {{ $menuText }}"></i>
                            <span class="flex-1 text-left {{ $menuText }}">โปรโมชั่น</span>
                            <i class="fa-solid text-xs transition-transform duration-300 {{ $menuText }}"
                            :class="promotion ? 'fa-minus rotate-180' : 'fa-plus'"></i>
                        </button>

                        <ul
                            x-ref="promotionMenu"
                            class="{{ $submenu }}"
                            :style="promotion
                                ? 'max-height:' + $refs.promotionMenu.scrollHeight + 'px'
                                : 'max-height:0px'"
                        >
                            <li><a href="/webpanel/promotion-management" class="{{ $subLink }}">จัดการ</a></li>
                            <li><a href="/webpanel/promotion-view" class="{{ $subLink }}">สร้างโปรโมชั่น</a></li>
                            <li><a href="/webpanel/report/status-type" class="{{ $subLink }}">สถานะการใช้งาน</a></li>
                        </ul>
                    </li>
                    <hr class="mt-2 mb-2">
                    --}}

                    {{-- Ordering --}}
                    <li x-data="{ ordering: false }" :class="{ '{{ $openBg }}': ordering }">
                        <button @click="ordering = !ordering" class="{{ $topButton }}">
                            <i class="fa-solid fa-basket-shopping {{ $menuText }}"></i>
                            <span class="flex-1 text-left {{ $menuText }}">สั่งสินค้า</span>
                            <i class="fa-solid text-xs transition-transform duration-300 {{ $menuText }}"
                            :class="ordering ? 'fa-minus rotate-180' : 'fa-plus'"></i>
                        </button>

                        <ul
                            x-ref="orderingMenu"
                            class="{{ $submenu }}"
                            :style="ordering
                                ? 'max-height:' + $refs.orderingMenu.scrollHeight + 'px'
                                : 'max-height:0px'"
                        >
                            <li>
                                <a href="/webpanel/ordering" class="{{ $subLink }}">
                                    สร้างออเดอร์ใหม่
                                </a>
                            </li>
                        </ul>
                    </li>
                    <hr class="mt-2 mb-2">

                    {{-- Alert --}}
                    <li x-data="{ alert: false }" :class="{ '{{ $openBg }}': alert }">
                        <button @click="alert = !alert" class="{{ $topButton }}">
                            <i class="fa-regular fa-bell {{ $menuText }}"></i>
                            <span class="flex-1 text-left {{ $menuText }}">แจ้งเตือน</span>
                            <p class="text-xs bg-red-600 text-white px-2 rounded-full items-center">
                                {{ $statusAlert }}
                            </p>
                        </button>

                        <ul
                            x-ref="alertMenu"
                            class="{{ $submenu }}"
                            :style="alert
                                ? 'max-height:' + $refs.alertMenu.scrollHeight + 'px'
                                : 'max-height:0px'"
                        >
                            <li>
                                <a href="/webpanel/customer/status/waiting" class="{{ $subLinkFlex }}">
                                    <span>รอดำเนินการ</span>
                                    <p class="text-center text-xs bg-blue-600 text-white px-2 rounded-full">
                                        {{ $statusWaiting }}
                                    </p>
                                </a>
                            </li>

                            <li>
                                <a href="/webpanel/customer/status/new_registration" class="{{ $subLinkFlex }}">
                                    <span>ลงทะเบียนใหม่</span>
                                    <p class="text-xs bg-cyan-600 text-white px-2 rounded-full">
                                        {{ $statusRegistration }}
                                    </p>
                                </a>
                            </li>

                            <li>
                                <a href="/webpanel/customer/status/latest_update" class="{{ $subLinkFlex }}">
                                    <span>อัปเดตข้อมูล</span>
                                    <p class="text-xs bg-rose-600 text-white px-2 rounded-full">
                                        {{ $statusUpdated }}
                                    </p>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <hr class="mt-2 mb-2">

                    {{-- Setting --}}
                    <li>
                        <a href="/webpanel/setting" class="{{ $topLink }}">
                            <i class="fa-solid fa-gear {{ $menuText }}"></i>
                            <span class="{{ $menuText }}">ตั้งค่าระบบ</span>
                        </a>
                    </li>
                    <hr class="mt-2 mb-2">

                    {{-- Logout (hover สีแดงเพื่อแยกว่าเป็นปุ่มออกจากระบบ) --}}
                    <li>
                        <a href="#"
                            id="logout-btn"
                            class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-red-800/50 {{ $linkText }} !no-underline">
                            <i class="fa-solid fa-power-off text-red-500/50"></i>
                            <span class="text-red-500/50">ออกจากระบบ</span>
                        </a>

                        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="hidden">
                            @csrf
                        </form>
                    </li>

                    <script>
                        document.getElementById('logout-btn').addEventListener('click', function(event) {
                            event.preventDefault();

                            Swal.fire({
                                title: 'ออกจากระบบใช่หรือไม่?',
                                text: "กรุณายืนยัน",
                                icon: 'question',
                                showCancelButton: true,
                                confirmButtonText: 'ออกจากระบบ',
                                cancelButtonText: 'ยกเลิก'
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    document.getElementById('logout-form').submit();
                                }
                            });
                        });
                    </script>

                </ul>

                <div
                    x-data="{ open: true }"
                    x-show="open"
                    x-transition
                    class="mt-6 rounded-xl !bg-red-900/50 p-4 text-white shadow-lg mx-3"
                    role="alert"
                >
                    {{-- Header --}}
                    <div class="flex items-center mb-4">
                        <span class="text-xm font-semibold bg-red-800 px-3 mx-auto py-1 rounded-full">
                            แจ้งเตือนระบบ
                        </span>

                        <button
                            @click="open = false"
                            class="ml-auto flex h-7 w-7 items-center justify-center !rounded-full hover:bg-white/30 transition"
                            aria-label="Close"
                        >
                            ✕
                        </button>
                    </div>

                    {{-- Alert list --}}
                    <div class="space-y-3 text-sm">

                        {{-- อัปเดตใหม่ --}}
                        <a
                            href="/webpanel/customer/status/latest_update"
                            class="flex items-center justify-between rounded-lg bg-white/10 px-3 py-2 hover:bg-red-800 !no-underline transition"
                        >
                            <span class="flex items-center gap-2 text-base text-white">
                                อัปเดต
                                <span class="text-xs bg-yellow-400 text-black px-2 py-0.5 rounded-full">
                                    NEW
                                </span>
                            </span>

                            <span class="text-xs font-semibold bg-red-700 px-2 py-1 rounded-full text-white">
                                {{ $statusUpdated }}
                            </span>
                        </a>

                        {{-- ลงทะเบียนใหม่ --}}
                        <a
                            href="/webpanel/customer/status/new_registration"
                            class="flex items-center justify-between rounded-lg bg-white/10 px-3 py-2 hover:bg-red-800 !no-underline transition"
                        >
                            <span class="text-base text-white">
                                ลงทะเบียนใหม่
                            </span>

                            <span class="text-xs font-semibold bg-blue-700 px-2 py-1 rounded-full text-white">
                                {{ $statusRegistration }}
                            </span>
                        </a>

                    </div>
                </div>

            </nav>
        </div>
    </aside>
</div>
