import { Menu, MenuButton, MenuItem, MenuItems } from '@headlessui/react';
import { Link } from '@inertiajs/react';
import { AnimatePresence, motion } from 'framer-motion';
import { createContext, useContext } from 'react';

const DropdownContext = createContext(false);

/** Headless UI resuelve teclado y accesibilidad; Framer Motion, la animación. */
const Dropdown = ({ children }) => (
    <Menu as="div" className="relative">
        {({ open }) => (
            <DropdownContext.Provider value={open}>
                {children}
            </DropdownContext.Provider>
        )}
    </Menu>
);

/** Es el botón que abre el menú: no anidar otro <button> adentro. */
const Trigger = ({ className = '', children }) => (
    <MenuButton className={className}>{children}</MenuButton>
);

const Content = ({ align = 'right', className = '', children }) => {
    const open = useContext(DropdownContext);
    const alineacion =
        align === 'left' ? 'start-0 origin-top-left' : 'end-0 origin-top-right';

    return (
        <AnimatePresence>
            {open && (
                <MenuItems
                    static
                    as={motion.div}
                    initial={{ opacity: 0, scale: 0.96, y: -4 }}
                    animate={{ opacity: 1, scale: 1, y: 0 }}
                    exit={{ opacity: 0, scale: 0.96, y: -4 }}
                    transition={{ duration: 0.15 }}
                    className={`absolute z-50 mt-2 w-64 rounded-lg border border-superficie-300 bg-superficie-50 py-1 shadow-lg focus:outline-none ${alineacion} ${className}`}
                >
                    {children}
                </MenuItems>
            )}
        </AnimatePresence>
    );
};

/** Opción del menú que no navega. */
const Boton = ({ className = '', children, ...props }) => (
    <MenuItem>
        <button
            type="button"
            {...props}
            className={`flex min-h-12 w-full items-center px-4 py-2 text-start text-base font-semibold text-texto-800 data-[focus]:bg-primario-50 data-[focus]:text-primario-800 ${className}`}
        >
            {children}
        </button>
    </MenuItem>
);

const DropdownLink = ({ className = '', children, ...props }) => (
    <MenuItem>
        <Link
            {...props}
            className={`flex min-h-12 w-full items-center px-4 py-2 text-start text-base font-semibold text-texto-800 data-[focus]:bg-primario-50 data-[focus]:text-primario-800 data-[focus]:ring-2 data-[focus]:ring-inset data-[focus]:ring-acento-500 ${className}`}
        >
            {children}
        </Link>
    </MenuItem>
);

Dropdown.Trigger = Trigger;
Dropdown.Content = Content;
Dropdown.Link = DropdownLink;
Dropdown.Boton = Boton;

export default Dropdown;
