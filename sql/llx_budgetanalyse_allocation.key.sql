-- Copyright (C) 2026		SuperAdmin
--
-- This program is free software: you can redistribute it and/or modify
-- it under the terms of the GNU General Public License as published by
-- the Free Software Foundation, either version 3 of the License, or
-- (at your option) any later version.
--
-- This program is distributed in the hope that it will be useful,
-- but WITHOUT ANY WARRANTY; without even the implied warranty of
-- MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
-- GNU General Public License for more details.
--
-- You should have received a copy of the GNU General Public License
-- along with this program.  If not, see <https://www.gnu.org/licenses/>.


ALTER TABLE llx_budgetanalyse_allocation ADD INDEX idx_budgetanalyse_allocation_axis (fk_axis);
ALTER TABLE llx_budgetanalyse_allocation ADD INDEX idx_budgetanalyse_allocation_element (elementtype, elementid);
ALTER TABLE llx_budgetanalyse_allocation ADD INDEX idx_budgetanalyse_allocation_entity (entity);

ALTER TABLE llx_budgetanalyse_allocation ADD CONSTRAINT fk_budgetanalyse_allocation_axis FOREIGN KEY (fk_axis) REFERENCES llx_budgetanalyse_axis(rowid);
