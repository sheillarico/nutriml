
import { useEffect, useState } from 'react'
import { NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom'
import { useAuth } from '../auth/AuthContext.jsx'
import Logo from './Logo.jsx'

const links = [
  { to: '/', label: 'Dashboard', end: true },
  { to: '/records', label: 'Records' },
  { to: '/add', label: 'Add data' },
  { to: '/imports', label: 'Imports' },
]

export default function Layout() {
  const { user, logout } = useAuth()
  const navigate = useNavigate()
  const { pathname } = useLocation()
  const [open, setOpen] = useState(false)

  // Close mobile navigation whenever the route changes
  useEffect(() => {
    setOpen(false)
  }, [pathname])

  // Sign out user
  const signOut = async () => {
    await logout()
    navigate('/login')
  }

  return (
    <div className="shell">

      {/* Mobile Topbar */}
      <header className="topbar">
        <Logo
          className="logo-sm"
          variant="icon"
        />

        <button
          type="button"
          className="btn menu-btn"
          aria-expanded={open}
          aria-controls="side-nav"
          onClick={() => setOpen((o) => !o)}
        >
          {open ? 'Close' : 'Menu'}
        </button>
      </header>

      {/* Sidebar Navigation */}
      <aside
        id="side-nav"
        className={`sidebar ${open ? 'open' : ''}`}
      >

        {/* Brand Logo */}
        <div className="brand">
          <Logo
            className="logo-full"
            variant="full"
          />

          <div className="brand-sub">
            San Jose, Camarines Sur
          </div>
        </div>

        {/* Navigation Links */}
        <nav aria-label="Main">
          {links.map((link) => (
            <NavLink
              key={link.to}
              to={link.to}
              end={link.end}
              className={({ isActive }) =>
                isActive ? 'nav active' : 'nav'
              }
            >
              {link.label}
            </NavLink>
          ))}
        </nav>

        {/* Sidebar Footer */}
        <div className="sidebar-foot">
          <div className="user">
            {user?.name}
          </div>

          <div className="user-sub">
            {user?.email}
          </div>

          <button
            type="button"
            className="btn btn-block"
            onClick={signOut}
          >
            Sign out
          </button>
        </div>
      </aside>

      {/* Mobile Sidebar Overlay */}
      {open && (
        <div
          className="scrim"
          onClick={() => setOpen(false)}
        />
      )}

      {/* Main Content */}
      <main className="content">
        <Outlet />
      </main>

    </div>
  )
}
