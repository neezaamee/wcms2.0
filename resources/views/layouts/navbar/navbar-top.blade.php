<nav class="navbar navbar-light navbar-glass navbar-top navbar-expand">

    <button class="btn navbar-toggler-humburger-icon navbar-toggler me-1 me-sm-3" type="button" data-bs-toggle="collapse"
        data-bs-target="#navbarVerticalCollapse" aria-controls="navbarVerticalCollapse" aria-expanded="false"
        aria-label="Toggle Navigation"><span class="navbar-toggle-icon"><span class="toggle-line"></span></span></button>
    <a class="navbar-brand me-1 me-sm-3" href="{{ url('/dashboard') }}">
        <div class="d-flex align-items-center">
            <img class="me-2" src="{{ asset('assets/img/team/ctpf-logo.png') }}" alt="WCMS Logo"
                width="36" /><span class="font-sans-serif text-primary fw-bold">WCMS</span>
        </div>
    </a>
    {{-- <ul class="navbar-nav align-items-center d-none d-lg-block">
              <li class="nav-item">
                <div class="search-box" data-list='{"valueNames":["title"]}'>
                  <form class="position-relative" data-bs-toggle="search" data-bs-display="static">
                    <input class="form-control search-input fuzzy-search" type="search" placeholder="Search..." aria-label="Search" />
                    <span class="fas fa-search search-box-icon"></span>

                  </form>
                  <div class="btn-close-falcon-container position-absolute end-0 top-50 translate-middle shadow-none" data-bs-dismiss="search">
                    <button class="btn btn-link btn-close-falcon p-0" aria-label="Close"></button>
                  </div>
                  <div class="dropdown-menu border font-base start-0 mt-2 py-0 overflow-hidden w-100">
                    <div class="scrollbar list py-3" style="max-height: 24rem;">
                      <h6 class="dropdown-header fw-medium text-uppercase px-x1 fs-11 pt-0 pb-2">Recently Browsed</h6><a class="dropdown-item fs-10 px-x1 py-1 hover-primary" href="{{ url('app/events/event-detail.html') }}">
                        <div class="d-flex align-items-center">
                          <span class="fas fa-circle me-2 text-300 fs-11"></span>

                          <div class="fw-normal title">Pages <span class="fas fa-chevron-right mx-1 text-500 fs-11" data-fa-transform="shrink-2"></span> Events</div>
                        </div>
                      </a>
                      <a class="dropdown-item fs-10 px-x1 py-1 hover-primary" href="{{ url('app/e-commerce/customers.html') }}">
                        <div class="d-flex align-items-center">
                          <span class="fas fa-circle me-2 text-300 fs-11"></span>

                          <div class="fw-normal title">E-commerce <span class="fas fa-chevron-right mx-1 text-500 fs-11" data-fa-transform="shrink-2"></span> Customers</div>
                        </div>
                      </a>

                      <hr class="text-200 dark__text-900" />
                      <h6 class="dropdown-header fw-medium text-uppercase px-x1 fs-11 pt-0 pb-2">Suggested Filter</h6><a class="dropdown-item px-x1 py-1 fs-9" href="{{ url('app/e-commerce/customers.html') }}">
                        <div class="d-flex align-items-center"><span class="badge fw-medium text-decoration-none me-2 badge-subtle-warning">customers:</span>
                          <div class="flex-1 fs-10 title">All customers list</div>
                        </div>
                      </a>
                      <a class="dropdown-item px-x1 py-1 fs-9" href="{{ url('app/events/event-detail.html') }}">
                        <div class="d-flex align-items-center"><span class="badge fw-medium text-decoration-none me-2 badge-subtle-success">events:</span>
                          <div class="flex-1 fs-10 title">Latest events in current month</div>
                        </div>
                      </a>
                      <a class="dropdown-item px-x1 py-1 fs-9" href="app/e-commerce/product/product-grid.html">
                        <div class="d-flex align-items-center"><span class="badge fw-medium text-decoration-none me-2 badge-subtle-info">products:</span>
                          <div class="flex-1 fs-10 title">Most popular products</div>
                        </div>
                      </a>

                      <hr class="text-200 dark__text-900" />
                      <h6 class="dropdown-header fw-medium text-uppercase px-x1 fs-11 pt-0 pb-2">Files</h6><a class="dropdown-item px-x1 py-2" href="#!">
                        <div class="d-flex align-items-center">
                          <div class="file-thumbnail me-2"><img class="border h-100 w-100 object-fit-cover rounded-3" src="{{ asset('assets/img/products/3-thumb.png') }}" alt="" /></div>
                          <div class="flex-1">
                            <h6 class="mb-0 title">iPhone</h6>
                            <p class="fs-11 mb-0 d-flex"><span class="fw-semi-bold">Antony</span><span class="fw-medium text-600 ms-2">27 Sep at 10:30 AM</span></p>
                          </div>
                        </div>
                      </a>
                      <a class="dropdown-item px-x1 py-2" href="#!">
                        <div class="d-flex align-items-center">
                          <div class="file-thumbnail me-2"><img class="img-fluid" src="{{ asset('assets/img/icons/zip.png') }}" alt="" /></div>
                          <div class="flex-1">
                            <h6 class="mb-0 title">Falcon v1.8.2</h6>
                            <p class="fs-11 mb-0 d-flex"><span class="fw-semi-bold">John</span><span class="fw-medium text-600 ms-2">30 Sep at 12:30 PM</span></p>
                          </div>
                        </div>
                      </a>

                      <hr class="text-200 dark__text-900" />
                      <h6 class="dropdown-header fw-medium text-uppercase px-x1 fs-11 pt-0 pb-2">Members</h6><a class="dropdown-item px-x1 py-2" href="{{ url('pages/user/profile.html') }}">
                        <div class="d-flex align-items-center">
                          <div class="avatar avatar-l status-online me-2">
                            <img class="rounded-circle" src="{{ asset('assets/img/team/1.jpg') }}" alt="" />

                          </div>
                          <div class="flex-1">
                            <h6 class="mb-0 title">Anna Karinina</h6>
                            <p class="fs-11 mb-0 d-flex">Technext Limited</p>
                          </div>
                        </div>
                      </a>
                      <a class="dropdown-item px-x1 py-2" href="{{ url('pages/user/profile.html') }}">
                        <div class="d-flex align-items-center">
                          <div class="avatar avatar-l me-2">
                            <img class="rounded-circle" src="{{ asset('assets/img/team/2.jpg') }}" alt="" />

                          </div>
                          <div class="flex-1">
                            <h6 class="mb-0 title">Antony Hopkins</h6>
                            <p class="fs-11 mb-0 d-flex">Brain Trust</p>
                          </div>
                        </div>
                      </a>
                      <a class="dropdown-item px-x1 py-2" href="{{ url('pages/user/profile.html') }}">
                        <div class="d-flex align-items-center">
                          <div class="avatar avatar-l me-2">
                            <img class="rounded-circle" src="{{ asset('assets/img/team/3.jpg') }}" alt="" />

                          </div>
                          <div class="flex-1">
                            <h6 class="mb-0 title">Emma Watson</h6>
                            <p class="fs-11 mb-0 d-flex">Google</p>
                          </div>
                        </div>
                      </a>

                    </div>
                    <div class="text-center mt-n3">
                      <p class="fallback fw-bold fs-8 d-none">No Result Found.</p>
                    </div>
                  </div>
                </div>
              </li>
            </ul> --}}

    @if(session()->has('original_user_id'))
        <div class="alert alert-soft-warning d-flex align-items-center mb-0 px-3 py-1 me-2" role="alert">
            <span class="fas fa-user-secret me-2"></span>
            <span class="fs--1 me-2 d-none d-sm-inline">Viewing as Role</span>
            <a href="{{ route('impersonate.stop') }}" class="btn btn-sm btn-warning rounded-pill border-0 py-0">Stop</a>
        </div>
    @endif

    {{-- Profile Options --}}
    <ul class="navbar-nav navbar-nav-icons ms-auto flex-row align-items-center">
        <li class="nav-item dropdown">
            <button type="button" class="nav-link btn btn-link pe-0 ps-2 border-0" id="navbarDropdownUser"
                data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Open user account menu">
                <div class="avatar avatar-xl">
                    @if(auth()->user()?->staff?->photo)
                        <img class="rounded-circle" src="{{ asset('storage/' . auth()->user()->staff->photo) }}" alt="{{ auth()->user()->name }}" style="object-fit: cover;" />
                    @elseif(auth()->check())
                        <div class="avatar-name rounded-circle bg-primary text-white fw-bold">
                            <span>{{ strtoupper(auth()->user()->initials()) }}</span>
                        </div>
                    @else
                        <img class="rounded-circle" src="{{ asset('assets/img/team/ctpf-logo.png') }}" alt="User" />
                    @endif
                </div>
            </button>
            <div class="dropdown-menu dropdown-caret dropdown-menu-end py-0"
                aria-labelledby="navbarDropdownUser">
                <div class="bg-white dark__bg-1000 rounded-2 py-2">
                    @auth
                        <div class="px-3 py-1">
                            <div class="fw-bold text-dark fs--1">{{ \Illuminate\Support\Str::title(auth()->user()->name) }}</div>
                            <span class="badge badge-soft-primary fs--2">{{ ucwords(str_replace('_', ' ', auth()->user()->getRoleNames()->first() ?? 'user')) }}</span>
                        </div>
                    @endauth
                    @guest
                        <a class="dropdown-item fw-bold" href="{{ route('login') }}">Login</a>
                    @endguest

                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item" href="{{ route('profile') }}"><span class="fas fa-user-circle me-2 text-primary fs--2"></span>Profile &amp; Account</a>
                    @unlessrole('super_admin')
                    <a class="dropdown-item" href="{{ route('feedback.create') }}"><span class="fas fa-comment-dots me-2 text-info fs--2"></span>Feedback</a>
                    @endunlessrole

                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item text-danger" href="{{ route('logout') }}"
                        onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                        <span class="fas fa-sign-out-alt me-2 fs--2"></span>Logout
                    </a>
                    <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                        @csrf
                    </form>
                </div>
            </div>
        </li>
    </ul>
</nav>
