import "./index.css";

/** Loading indicator with a short label for screen readers and sighted users. */
const Spinner = ({ label = "Chargement…" }: { label?: string }) => (
  <div className="Spinner" role="status">
    <span className="SpinnerCircle" aria-hidden="true" />
    <span>{label}</span>
  </div>
);

export default Spinner;
