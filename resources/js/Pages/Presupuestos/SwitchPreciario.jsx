import { formatMes } from '@/lib/formato';
import { motion } from 'framer-motion';

/** Radios con forma de interruptor. Sin versión vigente, la opción queda deshabilitada. */
export default function SwitchPreciario({ preciarios, valor, onElegir }) {
    return (
        <fieldset>
            <legend className="text-sm font-semibold text-texto-800">
                Preciario
            </legend>
            <div className="mt-1 grid grid-cols-1 gap-1 rounded-xl border border-superficie-300 bg-superficie-200 p-1 sm:grid-cols-2">
                {preciarios.map((p) => {
                    const elegido = valor === p.id;
                    const disponible = !!p.mesBase;

                    return (
                        <label
                            key={p.id}
                            className={`relative rounded-lg px-4 py-3 text-center focus-within:ring-2 focus-within:ring-acento-500 ${disponible ? 'cursor-pointer' : 'cursor-not-allowed'}`}
                        >
                            {elegido && (
                                <motion.span
                                    layoutId="preciario-elegido"
                                    transition={{ duration: 0.2 }}
                                    className="absolute inset-0 rounded-lg bg-primario-700"
                                />
                            )}
                            <input
                                type="radio"
                                name="preciario_id"
                                value={p.id}
                                checked={elegido}
                                disabled={!disponible}
                                onChange={() => onElegir(p.id)}
                                className="sr-only"
                            />
                            <span
                                className={`relative block font-bold ${elegido ? 'text-white' : disponible ? 'text-texto-800' : 'text-texto-500'}`}
                            >
                                {p.nombre}
                            </span>
                            <span
                                className={`relative block text-xs ${elegido ? 'text-primario-100' : 'text-texto-600'}`}
                            >
                                {disponible
                                    ? `Mes base ${formatMes(p.mesBase)}`
                                    : 'No disponible: todavía no tiene precios cargados'}
                            </span>
                        </label>
                    );
                })}
            </div>
        </fieldset>
    );
}
