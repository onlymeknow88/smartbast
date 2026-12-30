import { Bar, BarChart, CartesianGrid, XAxis, YAxis } from 'recharts';
import {
    ChartContainer,
    ChartLegend,
    ChartLegendContent,
    ChartTooltip,
    ChartTooltipContent,
} from '@/components/ui/chart';

export function Charts({ charts, fetchHistory }) {
    // Log the charts data for debugging
    console.log('Charts Data:', charts);

    // Ensure charts.config exists and has default values if missing
    // Di dalam Charts.jsx
const config = charts?.config || {
    allData: {label: 'All Data', color: '#517789'},
    onTime: {label: 'On Time (On Track < 12 Days)', color: '#45d483'},
    delayed: {label: 'Terlambat (Waiting > 12 Days)', color: '#f7b750'},
};

    const { onTime, delayed, allData } = config;

    const handleBarClick = (data) => {
        if (data && data.label) {
            console.log('Bar clicked:', data.label);

            if (data.label == 'OnTime') {
                fetchHistory('OnTime');
            } else if (data.label == 'Delayed') {
                fetchHistory('Delayed');
            } else {
                fetchHistory('');
            }
        }
    };

    return (
        <ChartContainer config={config} className="lg:h-[400px] w-full">
            <BarChart accessibilityLayer data={charts?.data || []}>
                {/* Grid lines */}
                <CartesianGrid vertical={false} />

                {/* X-Axis: Use "label" as the data key */}
                <XAxis dataKey="label" tickLine={false} tickMargin={10} axisLine={false} />

                {/* Y-Axis */}
                <YAxis tickLine={false} axisLine={false} />

                {/* Tooltip */}
                <ChartTooltip content={<ChartTooltipContent />} />

                {/* Legend */}
                <ChartLegend content={<ChartLegendContent />} />

                {/* Bars */}
                <Bar
                    dataKey="allData"
                    fill={allData.color}
                    radius={4}
                    name={allData.label}
                    isAnimationActive={false} // Disable animation to avoid issues with missing keys
                    onClick={handleBarClick}
                />
                <Bar
                    dataKey="delayed"
                    fill={delayed.color}
                    radius={4}
                    name={delayed.label}
                    isAnimationActive={false} // Disable animation to avoid issues with missing keys
                    onClick={handleBarClick}
                />
                <Bar
                    dataKey="onTime"
                    fill={onTime.color}
                    radius={4}
                    name={onTime.label}
                    isAnimationActive={false} // Disable animation to avoid issues with missing keys
                    onClick={handleBarClick}
                />
            </BarChart>
        </ChartContainer>
    );
}
