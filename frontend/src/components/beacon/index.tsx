import { toPercent } from "../../lib/timeline";
import type { Position } from "../../lib/types";
import "./index.css";

type BeaconProps = {
  position: Position;
  team: number;
  kind: "kill" | "objective";
  active: boolean;
  label: string;
  onHover: (hovered: boolean) => void;
};

/** An event (kill, objective) on the map. Highlighted together with its kill-feed entry. */
const Beacon = ({ position, team, kind, active, label, onHover }: BeaconProps) => (
  <span
    className={`Beacon ${kind} ${team === 100 ? "team-blue" : "team-red"}${active ? " active" : ""}`}
    style={{ left: toPercent(position.x) + "%", bottom: toPercent(position.y) + "%" }}
    title={label}
    onMouseEnter={() => onHover(true)}
    onMouseLeave={() => onHover(false)}
  />
);

export default Beacon;
